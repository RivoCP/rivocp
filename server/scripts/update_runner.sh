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
VERIFY_SHA256=0
SHA256_URL=""
ARCHIVE_NAME="ISPConfig-3.tar.gz"

download_file() {
	local src_url="$1"
	local dst_file="$2"
	if [ -n "${GITHUB_TOKEN}" ] ; then
		wget -q --header="Authorization: Bearer ${GITHUB_TOKEN}" -O "${dst_file}" "${src_url}"
	else
		wget -q -O "${dst_file}" "${src_url}"
	fi
}

if [[ "$SOURCE" == "stable" ]] ; then
	VERSION_URL="${ISPCONFIG_VERSION_URL:-https://github.com/${ISPCONFIG_REPO}/releases/latest/download/ispconfig3_version.txt}"
	LATEST_VER=""
	if [ -n "${GITHUB_TOKEN}" ] ; then
		LATEST_VER=$(wget -qO- --header="Authorization: Bearer ${GITHUB_TOKEN}" "${VERSION_URL}" | tr -d '[:space:]')
	else
		LATEST_VER=$(wget -qO- "${VERSION_URL}" | tr -d '[:space:]')
	fi
	if [[ -z "${LATEST_VER}" ]] ; then
		echo "Unable to determine latest stable release version from ${VERSION_URL}."
		exit 1
	fi
	ARCHIVE_NAME="ISPConfig-${LATEST_VER}.tar.gz"
	URL="https://github.com/${ISPCONFIG_REPO}/releases/download/v${LATEST_VER}/${ARCHIVE_NAME}"
	SHA256_URL="https://github.com/${ISPCONFIG_REPO}/releases/download/v${LATEST_VER}/${ARCHIVE_NAME}.sha256"
	VERIFY_SHA256=1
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
    download_file "${URL}" "${ARCHIVE_NAME}"
    if [ -f "${ARCHIVE_NAME}" ]
    then
        if [ "${VERIFY_SHA256}" -eq 1 ] ; then
            echo "Verifying SHA-256 checksum."
            download_file "${SHA256_URL}" "${ARCHIVE_NAME}.sha256"
            if [ ! -f "${ARCHIVE_NAME}.sha256" ] || ! sha256sum -c "${ARCHIVE_NAME}.sha256" ; then
                echo "ERROR: SHA-256 checksum verification failed! Aborting update."
                cd /tmp
                rm -rf "${tmpdir}"
                cd "$CURDIR"
                exit 1
            fi
        fi
        echo "Unpacking ISPConfig update."
        tar xzf "${ARCHIVE_NAME}" --strip-components=1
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
