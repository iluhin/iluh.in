#!/usr/bin/env bash
# Usage: ftp-mirror.sh <local dir> <remote dir> [extra mirror options]
# Uploads a folder over FTP. A stalled connection once left the live site half updated for hours,
# so every attempt has a time limit and starts again on a new connection.
# Needs FTP_USER, FTP_HOST and LFTP_PASSWORD. --delete only touches files inside <remote dir>.
set -u
src=$1 dst=$2 opts=${3:-}
limit=${FTP_LIMIT:-8m} # a normal upload takes up to 4 minutes
for try in 1 2 3; do
  # net:timeout: lftp itself waits 5 minutes on every silent transfer
  timeout -k 10 "$limit" lftp --env-password -u "$FTP_USER" "$FTP_HOST" -e "set ftp:ssl-allow yes; set net:max-retries 2; set net:timeout 30; mirror --reverse --delete --verbose $opts $src $dst; bye" && exit 0
  echo "::warning::Upload of $src failed or stalled, attempt $try of 3"
  sleep "${FTP_PAUSE:-15}"
done
echo "::error::$src is not fully uploaded, the site may have a mix of old and new files. Run the deploy again."
exit 1
