
/**
 * 1100CC - web application framework.
 * Copyright (C) 2026 LAB1100.
 *
 * See http://lab1100.com/1100cc/release for the latest version of 1100CC and its license.
 */

#include <unistd.h>
#include <sys/types.h>
#include <sys/wait.h>
#include <sys/stat.h>
#include <fcntl.h>
#include <pwd.h>
#include <signal.h>

#include <cctype>
#include <cerrno>
#include <csignal>
#include <cstdio>
#include <cstdint>
#include <cstdlib>
#include <cstring>

#include <chrono>
#include <map>
#include <memory>
#include <mutex>
#include <regex>
#include <string>
#include <thread>
#include <vector>

#include "shed.hpp"

/*
	Setuid wrapper around /usr/bin/docker that also normalizes the child's
	output. The supervising PHP process reads two kinds of JSON lines on
	stdout:

	  {"error":"<message>"}                                          (immediate)
	  {"statistics":{"total":N,"groups":{
		  "<group>":{"total":n,"endpoints":{"METHOD PATH":n,...},"errors":k},
		  ...
	  }}}                                                            (every 1s)

	Grouping is driven by the STATS_GROUP_REGEX envar. If set, it must be a
	regex with one capture group; any log line matching it updates the
	"current group" and subsequent endpoint hits accumulate under that key.
	Lines emitted before any match (or when the envar is unset) bucket under
	"(none)". Errors are only attributed to a group when they're directly
	tied to an in-line request (HTTP 5xx on an access-log line); free-form
	error log lines are still streamed via {"error":...} but not bucketed.

	Stdin is the supervisor liveness channel. The supervisor must give the
	proxy a stdin pipe and keep it OPEN (no writes required). When the
	supervisor exits (or, when launched via `ssh -T`, when the SSH channel
	drops) the pipe closes, stdin reads 0, and the proxy shuts the docker
	child down cleanly. Closing the stdin pipe at startup will cause the
	proxy to terminate immediately.

	`cmake --install` chgrp's this binary to `docker` and chmod's it 6755.
	The setgid bit gives the process egid=docker (which is what actually
	grants docker-socket access — supplementary groups don't transfer through
	plain setuid); the setuid bit gives euid=<owner>, so docker sees a
	consistent identity and HOME-based credential lookups
	(~/.docker/config.json) resolve to the owner.
*/

namespace DockerProxy {

	namespace Shed {

		// `docker compose up` prefixes each line with "<service>-<n>  | "; strip it.
		static std::string stripComposePrefix(const std::string& line) {

			size_t pos = line.find(" | ");
			if (pos != std::string::npos && pos < 40) {
				return line.substr(pos + 3);
			}
			return line;
		}
	}

	class ProgramClient {

		protected:

			std::mutex lock_write;

		public:

			void sendError(const std::string& message) {

				std::lock_guard<std::mutex> guard(lock_write);

				std::printf("{\"error\":\"%s\"}\n", LAB1100CCShed::escapeJSON(message).c_str());
				std::fflush(stdout);
			}

			void sendStatistics(const std::string& str_statistics) {

				std::lock_guard<std::mutex> guard(lock_write);

				std::printf("{\"statistics\":%s}\n", str_statistics.c_str());
				std::fflush(stdout);
			}
	};

	class Statistics {

		protected:

			struct GroupStats {
				uint64_t count_total = 0;
				std::map<std::string, uint64_t> map_endpoints;
				uint64_t count_errors = 0;
			};

			std::mutex lock_stats;
			uint64_t count_total = 0;
			std::map<std::string, GroupStats> map_groups;

		public:

			void recordEndpoint(const std::string& group, const std::string& endpoint) {

				std::lock_guard<std::mutex> guard(lock_stats);

				count_total++;

				GroupStats& gs = map_groups[group];
				gs.count_total++;
				gs.map_endpoints[endpoint]++;
			}

			void recordError(const std::string& group) {

				std::lock_guard<std::mutex> guard(lock_stats);

				map_groups[group].count_errors++;
			}

			std::string getStatistics() {

				std::lock_guard<std::mutex> guard(lock_stats);

				std::string str = "{\"total\":" + std::to_string(count_total) + ",\"groups\":{";

				bool first_g = true;
				for (const auto& gkv : map_groups) {

					if (!first_g) str += ',';
					first_g = false;

					str += '"';
					str += LAB1100CCShed::escapeJSON(gkv.first);
					str += "\":{\"total\":";
					str += std::to_string(gkv.second.count_total);
					str += ",\"endpoints\":{";

					bool first_e = true;
					for (const auto& ekv : gkv.second.map_endpoints) {

						if (!first_e) str += ',';
						first_e = false;

						str += '"';
						str += LAB1100CCShed::escapeJSON(ekv.first);
						str += "\":";
						str += std::to_string(ekv.second);
					}

					str += "},\"errors\":";
					str += std::to_string(gkv.second.count_errors);
					str += '}';
				}

				str += "}}";
				return str;
			}
	};

	class OutputReader {

		protected:

			int fd_pipe;
			Statistics& stats;
			ProgramClient& client;
			std::unique_ptr<std::regex> group_re;
			std::string current_group;

			// Uvicorn access lines: INFO:  172.20.0.1:38614 - "POST /mcp/mcp HTTP/1.1" 200 OK
			bool parseAccessLog(const std::string& line, std::string& endpoint_out, int& status_out) {

				static const std::regex re(R"#("([A-Z]+) ([^ "]+) HTTP/[0-9.]+" (\d{3}))#");

				std::smatch m;
				if (!std::regex_search(line, m, re)) return false;

				endpoint_out = m[1].str() + " " + m[2].str();
				status_out = std::atoi(m[3].str().c_str());
				return true;
			}

			// Flag genuine failures; ignore lifecycle ouput and INFO logs. Case-insensitive so it catches uvicorn's "ERROR" and compose's "Error response from daemon: …".
			bool isErrorLine(const std::string& line) {

				static const char* const needles[] = {"error", "critical", "traceback", "exception:"};

				std::string lower;
				lower.reserve(line.size());
				for (char c : line) lower += static_cast<char>(std::tolower(static_cast<unsigned char>(c)));

				for (const char* n : needles) {
					if (lower.find(n) != std::string::npos) return true;
				}
				return false;
			}

			// Internal traffic (docker HEALTHCHECK, debug probes) is not reported.
			bool isIgnoredEndpoint(const std::string& endpoint) {

				static const char* const ignored[] = {
					"GET /healthz",
					"GET /cache",
				};
				for (const char* p : ignored) {
					if (endpoint == p) return true;
				}
				return false;
			}

			void processLine(const std::string& raw) {

				if (raw.empty()) return;

				std::string line = Shed::stripComposePrefix(raw);

				// Set the current group first, so a line that is both a marker and an access-log line is attributed to its own group; captures joined with " | ".
				if (group_re) {
					std::smatch m;
					if (std::regex_search(line, m, *group_re) && m.size() >= 2) {
						std::string key;
						for (size_t i = 1; i < m.size(); ++i) {
							if (!m[i].matched) continue;
							if (!key.empty()) key += " | ";
							key += m[i].str();
						}
						if (!key.empty()) current_group = key;
					}
				}

				std::string endpoint;
				int status = 0;
				if (parseAccessLog(line, endpoint, status)) {

					if (isIgnoredEndpoint(endpoint)) return;

					stats.recordEndpoint(current_group, endpoint);

					if (status >= 500) {
						stats.recordError(current_group);
						client.sendError("upstream " + std::to_string(status) + " on " + endpoint);
					}
					return;
				}

				if (isErrorLine(line)) {
					client.sendError(line);
				}
			}

		public:

			OutputReader(int fd, Statistics& s, ProgramClient& c, const std::string& re_pattern)
				: fd_pipe(fd), stats(s), client(c), current_group("(none)") {

				if (re_pattern.empty()) return;

				try {
					group_re.reset(new std::regex(re_pattern));

					if (group_re->mark_count() < 1) {
						client.sendError("STATS_GROUP_REGEX must contain one capture group; grouping disabled");
						group_re.reset();
					}
				} catch (const std::regex_error& e) {
					client.sendError(std::string("STATS_GROUP_REGEX invalid: ") + e.what());
					group_re.reset();
				}
			}

			void run() {

				std::string buffer;
				char read_buf[4096];

				while (true) {

					ssize_t n = read(fd_pipe, read_buf, sizeof(read_buf));

					if (n < 0) {
						if (errno == EINTR) continue;
						break;
					}
					if (n == 0) break;

					buffer.append(read_buf, static_cast<size_t>(n));

					size_t pos;
					while ((pos = buffer.find('\n')) != std::string::npos) {

						std::string line = buffer.substr(0, pos);
						if (!line.empty() && line.back() == '\r') line.pop_back();

						processLine(line);

						buffer.erase(0, pos + 1);
					}
				}

				if (!buffer.empty()) processLine(buffer);
			}
	};

	class Program {

		protected:

			static pid_t pid_child;

			static void handleSignal(const int signum) {

				if (pid_child > 0) kill(pid_child, signum);
			}

			// `docker compose up` only stops containers, it doesn't remove them (and may even leave them running after a SIGKILL). A follow-up `down --remove-orphans` turns a normal exit into a full teardown and recovers the port.
			void runCleanup() {

				bool found_up = false;
				std::vector<char*> down_argv;
				down_argv.push_back(const_cast<char*>("docker"));

				for (int i = 1; i < argc; ++i) {

					if (std::strcmp(argv[i], "up") == 0) {

						down_argv.push_back(const_cast<char*>("down"));
						down_argv.push_back(const_cast<char*>("--remove-orphans"));
						down_argv.push_back(const_cast<char*>("--timeout"));
						down_argv.push_back(const_cast<char*>("5"));
						found_up = true;
						break;
					}

					down_argv.push_back(argv[i]);
				}
				down_argv.push_back(nullptr);

				if (!found_up) return;

				pid_t cleanup_pid = fork();
				if (cleanup_pid < 0) return;

				if (cleanup_pid == 0) {

					// Silence cleanup output so raw docker ouput can't leak past JSON.
					int devnull = open("/dev/null", O_WRONLY);
					if (devnull >= 0) {
						dup2(devnull, STDOUT_FILENO);
						dup2(devnull, STDERR_FILENO);
						close(devnull);
					}

					std::vector<char*> exec_env;
					exec_env.reserve(env_strings.size() + 1);
					for (auto& s : env_strings) exec_env.push_back(const_cast<char*>(s.c_str()));
					exec_env.push_back(nullptr);

					execve("/usr/bin/docker", down_argv.data(), exec_env.data());
					_exit(1);
				}

				int cleanup_status = 0;
				while (waitpid(cleanup_pid, &cleanup_status, 0) < 0) {
					if (errno != EINTR) break;
				}
			}

		public:

			int argc;
			char** argv;
			std::vector<std::string> env_strings;
			std::string group_regex;

			int run() {

				int pipefd[2];
				if (pipe(pipefd) != 0) {
					std::fprintf(stderr, "pipe failed: %s\n", std::strerror(errno));
					return 1;
				}

				pid_t pid = fork();
				if (pid < 0) {
					std::fprintf(stderr, "fork failed: %s\n", std::strerror(errno));
					return 1;
				}

				if (pid == 0) {

					// Child — merge stdout+stderr onto the pipe and exec docker.
					close(pipefd[0]);
					if (dup2(pipefd[1], STDOUT_FILENO) < 0 || dup2(pipefd[1], STDERR_FILENO) < 0) {
						std::fprintf(stderr, "dup2 failed: %s\n", std::strerror(errno));
						_exit(1);
					}
					close(pipefd[1]);

					// Inject up-flags: --abort-on-container-exit (so the supervisor sees a real termination on any container exit) and --no-color (so ANSI escapes	don't trip the access-log regex). Injected once, at the first `up` token.
					std::vector<char*> exec_argv;
					exec_argv.reserve(static_cast<size_t>(argc) + 3);
					exec_argv.push_back(const_cast<char*>("docker"));
					bool injected_up_flags = false;
					for (int i = 1; i < argc; ++i) {
						exec_argv.push_back(argv[i]);
						if (!injected_up_flags && std::strcmp(argv[i], "up") == 0) {
							exec_argv.push_back(const_cast<char*>("--abort-on-container-exit"));
							exec_argv.push_back(const_cast<char*>("--no-color"));
							injected_up_flags = true;
						}
					}
					exec_argv.push_back(nullptr);

					std::vector<char*> exec_env;
					exec_env.reserve(env_strings.size() + 1);
					for (auto& s : env_strings) exec_env.push_back(const_cast<char*>(s.c_str()));
					exec_env.push_back(nullptr);

					execve("/usr/bin/docker", exec_argv.data(), exec_env.data());
					std::fprintf(stderr, "execve /usr/bin/docker failed: %s\n", std::strerror(errno));
					_exit(1);
				}

				// Parent
				close(pipefd[1]);
				pid_child = pid;

				std::signal(SIGINT,  handleSignal);
				std::signal(SIGTERM, handleSignal);
				std::signal(SIGHUP,  handleSignal);
				std::signal(SIGPIPE, SIG_IGN);

				Statistics stats;
				ProgramClient client;
				OutputReader reader(pipefd[0], stats, client, group_regex);

				std::thread reader_thread([&reader]() {

					reader.run();
				});

				// Watch stdin for EOF: the supervisor-liveness signal from the file header. Meaningful for a pipe/socket; ttys and regular files are skipped.
				std::thread stdin_watcher;
				struct stat st;
				if (fstat(STDIN_FILENO, &st) == 0 &&
					(S_ISFIFO(st.st_mode) || S_ISSOCK(st.st_mode))) {
					stdin_watcher = std::thread([pid]() {
						char buf[64];
						while (true) {
							ssize_t n = read(STDIN_FILENO, buf, sizeof(buf));
							if (n > 0) continue;
							if (n < 0 && errno == EINTR) continue;
							break;
						}
						kill(pid, SIGTERM);
					});
				}

				int status = 0;

				while (true) {

					std::this_thread::sleep_for(std::chrono::seconds(1));

					client.sendStatistics(stats.getStatistics());

					pid_t result = waitpid(pid, &status, WNOHANG);
					if (result == pid || result < 0) {
						break;
					}
				}

				// Reader returns once the child closes its write end on exit.
				reader_thread.join();

				// Watcher is blocked in read(); it gets torn down with the process on exit.
				if (stdin_watcher.joinable()) stdin_watcher.detach();

				// Final cumulative emit so the supervisor sees closing totals.
				client.sendStatistics(stats.getStatistics());

				close(pipefd[0]);

				// Remove the project's containers/networks so the port is freed for next launch.
				runCleanup();

				if (WIFEXITED(status))   return WEXITSTATUS(status);
				if (WIFSIGNALED(status)) return 128 + WTERMSIG(status);
				return 1;
			}
	};

	pid_t Program::pid_child = 0;
}

namespace {

	// Forwarded from the caller's environment. Anything not on this list is dropped to avoid setuid-environment attacks (LD_*, IFS, PATH overrides, …).
	const char* const kForwardEnvAllowlist[] = {
		"COMPOSE_PROJECT_NAME",
		"COMPOSE_FILE",
		"COMPOSE_PROFILES",
		"COMPOSE_HTTP_TIMEOUT",
		"DOCKER_HOST",
		"DOCKER_CONFIG",
		"DOCKER_API_VERSION",
		"PORT_HTTP",
		"ALLOWED_HOSTS",
		"REFRESH_SECONDS",
	};
}

int main(int argc, char** argv) {

	// Resolve the binary owner via the setuid-elevated euid, so HOME points at the owner's account rather than the caller's.
	struct passwd* pw = getpwuid(geteuid());
	if (!pw) {
		std::fprintf(stderr, "getpwuid(%u) failed: %s\n",
					 static_cast<unsigned>(geteuid()), std::strerror(errno));
		return 1;
	}

	// Build the forwarded environment before dropping ids, getenv() still reflects the caller's environment at this point.
	std::vector<std::string> env_strings;
	env_strings.reserve(sizeof(kForwardEnvAllowlist) / sizeof(*kForwardEnvAllowlist) + 2);
	env_strings.emplace_back("PATH=/usr/bin:/bin");
	env_strings.emplace_back(std::string("HOME=") + pw->pw_dir);
	for (const char* name : kForwardEnvAllowlist) {
		const char* val = std::getenv(name);
		if (val) env_strings.emplace_back(std::string(name) + "=" + val);
	}

	// STATS_GROUP_REGEX is consumed by the proxy itself, not the docker child, so it is read here but not added to the forwarded env.
	const char* group_re_env = std::getenv("STATS_GROUP_REGEX");
	std::string group_regex = group_re_env ? group_re_env : "";

	// Collapse real ids onto effective ids so docker sees a consistent uid/gid and the forked child inherits the elevated identity.
	if (setgid(getegid()) != 0) {
		std::fprintf(stderr, "setgid failed: %s\n", std::strerror(errno));
		return 1;
	}
	if (setuid(geteuid()) != 0) {
		std::fprintf(stderr, "setuid failed: %s\n", std::strerror(errno));
		return 1;
	}

	DockerProxy::Program program;

	program.argc = argc;
	program.argv = argv;
	program.env_strings = std::move(env_strings);
	program.group_regex = std::move(group_regex);

	return program.run();
}
