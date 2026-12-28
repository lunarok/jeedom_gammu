#!/bin/bash
# Script exécuté par gammu à la réception d'un SMS
# Arguments : les fichiers du SMS (plusieurs s'il est long)
# DECODED_PARTS : nombre de parties d'un SMS long déjà rassemblé dans DECODED_1_TEXT...
# SMS_MESSAGES : nombre de SMS, leur texte est dans SMS_1_TEXT, SMS_2_TEXT...
LOG="#DIR#/../../../log/SMS.log"
INPUT="/var/spool/gammu/inbox"
FROM="${SMS_1_NUMBER//+}"

PREFIX="SMS"
COUNT="${SMS_MESSAGES:-1}"
if [ "${DECODED_PARTS:-0}" -gt 0 ]; then
  PREFIX="DECODED"
  COUNT="$DECODED_PARTS"
fi
MESSAGE=""
for ((i = 1; i <= COUNT; i++)); do
  PART="${PREFIX}_${i}_TEXT"
  MESSAGE="${MESSAGE}${!PART}"
done

curl -s -k -f -o /dev/null --max-time 60 --data-urlencode "phone=${FROM}" --data-urlencode "text=${MESSAGE}" "#URL#"
CODE=$?
echo "$(date) JEEDOM SMS from $FROM : $MESSAGE file=$* code=$CODE" >> "$LOG"

# en cas d'échec, le SMS est conservé dans la boîte de réception de gammu
if [ $CODE -eq 0 ]; then
  for FILE in "$@"; do
    rm -f "$INPUT/$(basename "$FILE")"
  done
fi
exit 0
