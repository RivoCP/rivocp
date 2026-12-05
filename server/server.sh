#!/bin/bash


PATH=/sbin:/usr/sbin:/bin:/usr/bin:/usr/local/sbin:/usr/local/bin:/usr/X11R6/bin

. /etc/profile

umask 022

if [ -f /usr/local/rivocp/server/lib/php.ini ]; then
        PHPINIOWNER=`stat -c %U /usr/local/rivocp/server/lib/php.ini`
        if [ $PHPINIOWNER == 'root' ] || [ $PHPINIOWNER == 'ispconfig'  ]; then
                export PHPRC=/usr/local/rivocp/server/lib
        fi
fi

cd /usr/local/rivocp/server
$(which php) -q \
    -d disable_classes= \
    -d disable_functions= \
    -d open_basedir= \
    /usr/local/rivocp/server/server.php "$@"

cd /usr/local/rivocp/security
$(which php) -q \
    -d disable_classes= \
    -d disable_functions= \
    -d open_basedir= \
    /usr/local/rivocp/security/check.php
