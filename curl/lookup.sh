#!/bin/sh
# Look up one BIN with BinAPI24 through RapidAPI.
# Send only the BIN, the first 6 to 8 digits of the card number: never the whole number.
#
#   RAPIDAPI_KEY=your-key sh lookup.sh 52294896
set -eu

HOST="binapi241.p.rapidapi.com"
KEY="${RAPIDAPI_KEY:-YOUR_RAPIDAPI_KEY}"
BIN="${1:-52294896}"

# The key is not set, or still the placeholder: the gateway would answer 403 as if you had no subscription.
case "$KEY" in
  YOUR_*)
    echo "Set RAPIDAPI_KEY to your RapidAPI key" >&2
    exit 2
    ;;
esac

# The whole value, not each of its lines: 6 to 8 characters, digits only.
case "$BIN" in
  *[!0-9]*) BIN="" ;;
esac
if [ "${#BIN}" -lt 6 ] || [ "${#BIN}" -gt 8 ]; then
  echo "Pass the first 6 to 8 digits of the card only" >&2
  exit 2
fi

curl --silent --show-error --fail-with-body --max-time 10 \
  "https://$HOST/bin-lookup/$BIN" \
  -H "X-RapidAPI-Key: $KEY" \
  -H "X-RapidAPI-Host: $HOST"
echo
