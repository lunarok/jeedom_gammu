#!/bin/bash

dir=$1
usb=$2
pin=$3

#création de la configuration USB

#config gammu
cp $dir/gammu-smsdrc /etc/gammu-smsdrc
cp $dir/SMSDreceive.sh /var/spool/gammu/SMSDreceive.sh
chmod 755 /var/spool/gammu/SMSDreceive.sh

    escaped="$4"

    # escape all backslashes first
    escaped="${escaped//\\/\\\\}"

    # escape slashes
    escaped="${escaped//\//\\/}"

    # escape asterisks
    escaped="${escaped//\*/\\*}"

    # escape full stops
    escaped="${escaped//./\\.}"

    # escape [ and ]
    escaped="${escaped//\[/\\[}"
    escaped="${escaped//\[/\\]}"

    # escape ^ and $
    escaped="${escaped//^/\\^}"
    escaped="${escaped//\$/\\\$}"

    # remove newlines
    escaped="${escaped//[$'\n']/}"

sed -i -e 's/#URL#/'${escaped}'/g' /var/spool/gammu/SMSDreceive.sh

    escaped="$2"

    # escape all backslashes first
    escaped="${escaped//\\/\\\\}"

    # escape slashes
    escaped="${escaped//\//\\/}"

    # escape asterisks
    escaped="${escaped//\*/\\*}"

    # escape full stops
    escaped="${escaped//./\\.}"

    # escape [ and ]
    escaped="${escaped//\[/\\[}"
    escaped="${escaped//\[/\\]}"

    # escape ^ and $
    escaped="${escaped//^/\\^}"
    escaped="${escaped//\$/\\\$}"

    # remove newlines
    escaped="${escaped//[$'\n']/}"

sed -i -e 's/#USB#/'${escaped}'/g' /etc/gammu-smsdrc

    escaped="$3"

    # escape all backslashes first
    escaped="${escaped//\\/\\\\}"

    # escape slashes
    escaped="${escaped//\//\\/}"

    # escape asterisks
    escaped="${escaped//\*/\\*}"

    # escape full stops
    escaped="${escaped//./\\.}"

    # escape [ and ]
    escaped="${escaped//\[/\\[}"
    escaped="${escaped//\[/\\]}"

    # escape ^ and $
    escaped="${escaped//^/\\^}"
    escaped="${escaped//\$/\\\$}"

    # remove newlines
    escaped="${escaped//[$'\n']/}"

sed -i -e 's/#PIN#/'${escaped}'/g' /etc/gammu-smsdrc

escaped="$1"

    # escape all backslashes first
    escaped="${escaped//\\/\\\\}"

    # escape slashes
    escaped="${escaped//\//\\/}"

    # escape asterisks
    escaped="${escaped//\*/\\*}"

    # escape full stops
    escaped="${escaped//./\\.}"

    # escape [ and ]
    escaped="${escaped//\[/\\[}"
    escaped="${escaped//\[/\\]}"

    # escape ^ and $
    escaped="${escaped//^/\\^}"
    escaped="${escaped//\$/\\\$}"

    # remove newlines
    escaped="${escaped//[$'\n']/}"

sed -i -e 's/#DIR#/'${escaped}'/g' /var/spool/gammu/SMSDreceive.sh

# Langue du service : sans UTF-8, les accents des SMS reçus deviennent des « ? »
# Fichier lu par systemd (première ligne) et par le script init.d (les deux)
if ! grep -qs '^LC_ALL=' /etc/default/gammu-smsd; then
  printf 'LC_ALL=C.UTF-8\nexport LC_ALL\n' >> /etc/default/gammu-smsd
fi

service gammu-smsd stop

sleep 5

service gammu-smsd start
