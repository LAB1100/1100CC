
/**
 * 1100CC - web application framework.
 * Copyright (C) 2026 LAB1100.
 *
 * See http://lab1100.com/1100cc/release for the latest version of 1100CC and its license.
 */

#ifndef LAB1100CCSHED
#define LAB1100CCSHED

#include <vector>
#include <string>
#include <chrono>
#include <cstdio>

namespace LAB1100CCShed {
	
	class ExecutionTimer {
			
		protected:
			
			typedef std::chrono::steady_clock type_timer;
			
			type_timer::time_point time_start;
			type_timer::time_point time_end;
		
		public:
		
			void start() {
				
				time_start = type_timer::now();
			}
			
			void stop() {
				
				time_end = type_timer::now();
			}
			
			std::string getTime() {
				
				std::string str_time = std::to_string(std::chrono::duration<double, std::milli> (time_end - time_start).count())+" ms";
				
				return str_time;
			}
	};	

	static std::vector<std::string> explode(const std::string &str, const std::string &delimiter) {
		
		std::vector<std::string> arr;
		
		int length_str = str.length();
		int length_delimiter = delimiter.length();
		
		int i = 0;
		int k = 0;
		
		while (i < length_str) {
			
			int j=0;
			
			while (i+j < length_str && j < length_delimiter && str[i+j] == delimiter[j]) {
				
				j++;
			}
				
			if (j == length_delimiter) { // Found delimiter

				arr.push_back(str.substr(k, i-k));
				
				i += length_delimiter;
				k = i;
			} else {
				
				i++;
			}
		}
		
		arr.push_back(str.substr(k, i-k));
		
		return arr;
	}
	
	static std::string escapeJSON(const std::string &s) {

		std::string out;
		out.reserve(s.size() + 2);

		for (char c : s) {

			switch (c) {
				case '"':  out += "\\\""; break;
				case '\\': out += "\\\\"; break;
				case '\b': out += "\\b"; break;
				case '\f': out += "\\f"; break;
				case '\n': out += "\\n"; break;
				case '\r': out += "\\r"; break;
				case '\t': out += "\\t"; break;
				default:
					if (static_cast<unsigned char>(c) < 0x20) {
						char buf[8];
						std::snprintf(buf, sizeof(buf), "\\u%04x", static_cast<unsigned char>(c));
						out += buf;
					} else {
						out += c;
					}
			}
		}

		return out;
	}
}

#endif
