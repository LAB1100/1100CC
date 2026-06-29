cmake_minimum_required(VERSION 3.0)

project(docker_proxy)

get_filename_component(PARENT_DIR ${CMAKE_CURRENT_SOURCE_DIR} DIRECTORY)

add_compile_options(-std=c++11 -Wall -Wextra -Wsign-conversion -O3 -march=native)

find_package(Threads REQUIRED)

# Include the LAB1100CC library
add_subdirectory(${PARENT_DIR}/LAB1100CC ${CMAKE_CURRENT_BINARY_DIR}/LAB1100CC)

add_executable(docker_proxy program.cpp)
target_link_libraries(docker_proxy PRIVATE LAB1100CC)
target_link_libraries(docker_proxy PRIVATE Threads::Threads)

install(TARGETS docker_proxy DESTINATION ${PARENT_DIR}/RUN)
install(CODE "
    execute_process(COMMAND chgrp docker \"${PARENT_DIR}/RUN/docker_proxy\")
    execute_process(COMMAND chmod 6755 \"${PARENT_DIR}/RUN/docker_proxy\")
")
