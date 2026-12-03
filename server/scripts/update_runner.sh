#!/bin/bash

PATH=/sbin:/usr/sbin:/bin:/usr/bin:/usr/local/sbin:/usr/local/bin:/usr/X11R6/bin

_UPD=1

# padding handles script being overwritten during updates
# see https://git.ispconfig.org/ispconfig/ispconfig3/issues/4227

##################################################
##################################################
##################################################
##################################################
##################################################
##################################################
##################################################
##################################################
##################################################
##################################################
##################################################
##################################################

SOURCE=$1
AUTOINSTALL_ARG=""
URL=""

# Parse additional arguments
shift
while [[ $# -gt 0 ]]; do
	case $1 in
		--autoinstall*)
			AUTOINSTALL_ARG="$1"
			shift
			;;
		*)
			shift
			;;
	esac
done

ISPCONFIG_REPO="${ISPCONFIG_REPO:-gOOvER/ispconfig3}"

if [[ "$SOURCE" == "stable" ]] ; then
	URL="https://github.com/${ISPCONFIG_REPO}/archive/refs/heads/main.tar.gz"
elif [[ "$SOURCE" == "nightly" || "$SOURCE" == "git-develop" ]] ; then
	URL="https://github.com/${ISPCONFIG_REPO}/archive/refs/heads/main.tar.gz"
elif [[ "$SOURCE" == git:* ]] ; then
	BRANCH="${SOURCE#git:}"
	URL="https://github.com/${ISPCONFIG_REPO}/archive/refs/heads/${BRANCH}.tar.gz"
else
	echo "Please choose an installation source (stable, nightly, git-develop, git:<branch>)"
	exit 1
fi

CURDIR=$PWD

cd /tmp

{
if [ -n "${_UPD}" ]
then
    {
        save_umask=`umask`
        umask 0077 \
        && tmpdir=`mktemp -dt "$(basename $0).XXXXXXXXXX"` \
        && test -d "${tmpdir}" \
        && cd "${tmpdir}"
        umask $save_umask
    } || {
        echo 'mktemp failed'
        exit 1
    }

    echo "Downloading ISPConfig update from GitHub (${ISPCONFIG_REPO})."
    if [ -n "${GITHUB_TOKEN}" ] ; then
        wget -q --header="Authorization: Bearer ${GITHUB_TOKEN}" -O ISPConfig-3.tar.gz "${URL}"
    else
        wget -q -O ISPConfig-3.tar.gz "${URL}"
    fi
    if [ -f ISPConfig-3.tar.gz ]
    then
        echo "Unpacking ISPConfig update."
        tar xzf ISPConfig-3.tar.gz --strip-components=1
        cd install/
        php -q \
            -d disable_classes= \
            -d disable_functions= \
            -d open_basedir= \
            update.php ${AUTOINSTALL_ARG}
        cd /tmp
        rm -rf "${tmpdir}"
    else
        echo "Unable to download the update."
		cd "$CURDIR"
        exit 1
    fi

fi

cd "$CURDIR"
exit 0
}
