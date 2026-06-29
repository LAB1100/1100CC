#!/bin/bash

###
 # 1100CC - web application framework.
 # Copyright (C) 2026 LAB1100.
 #
 # See http://lab1100.com/1100cc/release for the latest version of 1100CC and its license.
 ##

PATH_SCRIPT=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)
USER_OWNER=$(stat -c '%U' "$PATH_SCRIPT")
USER_GROUP="www-data"
USER_OWNER_PROGRAMS=$USER_GROUP
CHMOD_FOLDER=2750
CHMOD_FILE=0640
PATH_AFFIX=""
DO_DATA=0
DO_PROGRAMS=0

while [[ "$1" != '' ]]; do
	
	case "$1" in
		owner=* )
			USER_OWNER="${1#*=}"
		;;
		group=* )
			USER_GROUP="${1#*=}"
		;;
		affix=* )
			PATH_AFFIX="${1#*=}"
		;;
		+data )
			DO_DATA=1
		;;
		+programs )
			DO_PROGRAMS=1
		;;
		+unsafe )
			CHMOD_FOLDER=2770
			CHMOD_FILE=0660
		;;
        * )
			echo "Wrong target: $1."
			exit 1
    esac
    
    shift # Possible parameter $2 becomes $1
done

### APP

PATH_TARGET="$PATH_SCRIPT/APP$PATH_AFFIX";

ARR_PRUNE_PATHS=( # These paths will be skipped by the bulk update and handled separately
	"STORAGE"
	"CACHE"
)

ARR_PRUNE_ARGUMENTS=() # Result looks like: -path "target/path1" -prune -o -path "target/path2" -prune -o
for P in "${ARR_PRUNE_PATHS[@]}"; do
	ARR_PRUNE_ARGUMENTS+=("-path" "$PATH_TARGET/$P" "-prune" "-o")
done

sudo find -L "$PATH_TARGET" "${ARR_PRUNE_ARGUMENTS[@]}" -exec chown "$USER_OWNER:$USER_GROUP" {} +

sudo find -L "$PATH_TARGET" "${ARR_PRUNE_ARGUMENTS[@]}" -type d -exec chmod $CHMOD_FOLDER {} +
sudo find -L "$PATH_TARGET" "${ARR_PRUNE_ARGUMENTS[@]}" -type f -executable -exec chmod $CHMOD_FOLDER {} +
sudo find -L "$PATH_TARGET" "${ARR_PRUNE_ARGUMENTS[@]}" -type f -not -executable -exec chmod $CHMOD_FILE {} +

sudo chmod $CHMOD_FOLDER "$PATH_TARGET"

### APP DATA

if [[ $DO_DATA -eq 1 ]]; then

	for PATH_SUB in "$PATH_TARGET/STORAGE" "$PATH_TARGET/CACHE"; do
	
		if [[ -d "$PATH_SUB" ]]; then
		
			sudo chown -RL "$USER_OWNER:$USER_GROUP" "$PATH_SUB"
			
			sudo find -L "$PATH_SUB" -type d -exec chmod 2770 {} +
			sudo find -L "$PATH_SUB" -type f -exec chmod 0660 {} +
		fi
	done
fi

### SAFE

PATH_TARGET="$PATH_SCRIPT/SAFE$PATH_AFFIX"

if [[ -d "$PATH_TARGET" ]]; then

	sudo chown -R "$USER_OWNER:$USER_GROUP" "$PATH_TARGET"
	
	sudo chmod -R 2550 "$PATH_TARGET"
fi

### PROGRAMS

if [[ $DO_PROGRAMS -eq 1 ]]; then

	PATH_TARGET="$PATH_SCRIPT/PROGRAMS"

	if [[ -d "$PATH_TARGET" ]]; then
	
		sudo chown -RL "$USER_OWNER:$USER_GROUP" "$PATH_TARGET"
	
		sudo find -L "$PATH_TARGET" -type d -exec chmod $CHMOD_FOLDER {} +
		sudo find -L "$PATH_TARGET" -type f -executable -exec chmod $CHMOD_FOLDER {} +
		sudo find -L "$PATH_TARGET" -type f -not -executable -exec chmod $CHMOD_FILE {} +
		
		sudo chmod $CHMOD_FOLDER "$PATH_TARGET"
	fi
fi

PATH_TARGET="$PATH_SCRIPT/PROGRAMS/RUN"

if [[ -d "$PATH_TARGET" ]]; then
	
	sudo find -L "$PATH_TARGET" ! -name 'docker_*' -exec chown "$USER_OWNER_PROGRAMS:$USER_GROUP" {} +
    sudo find -L "$PATH_TARGET" -name 'docker_*' -exec chown "$USER_OWNER_PROGRAMS:docker" {} + # Set docker group
    
	sudo find -L "$PATH_TARGET" -type f -executable -exec chmod 6770 {} + # Make sure the binaries are owned and run as user (setuid) and group (setgid) (needed for docker)
fi
