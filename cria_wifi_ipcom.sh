#!/bin/bash

# IP do AP
AP_IP="192.168.55.15"
USUARIO="admin"
SENHA_BASE64="am9iYm94MjAyMw==" # jobbox2023 em base64
SSID="Teste"
SENHA_WIFI="teste12345"
HORA=$(date "+%Y;%m;%d;%H;%M;%S")

# LOGIN
echo "Fazendo login no AP..."
curl -s -c cookies.txt -X POST http://$AP_IP/goform/modules \
  -H "Content-Type: application/json" \
  -H "X-Requested-With: XMLHttpRequest" \
  -d "{
    \"sysLogin\": {
      \"username\": \"$USUARIO\",
      \"password\": \"$SENHA_BASE64\",
      \"logoff\": false,
      \"timeZone\": 12,
      \"time\": \"$HORA\"
    }
  }" > /dev/null

# CRIA SSID 2.4G
echo "Criando SSID $SSID na banda 2.4G..."
curl -s -b cookies.txt -X POST http://$AP_IP/goform/modules \
  -H "Content-Type: application/json" \
  -H "X-Requested-With: XMLHttpRequest" \
  -d "{
    \"wifiBasicSetIndoor\": {
      \"radio\": \"2.4G\",
      \"ssidIndex\": \"1\",
      \"ssid\": \"$SSID\",
      \"ssidEn\": true,
      \"broadcastSsid\": true,
      \"guestEn\": false,
      \"maxClientNum\": \"128\",
      \"ssidEncode\": \"utf-8\"
    },
    \"apSecuritySet\": {
      \"radio\": \"2.4G\",
      \"ssidIndex\": \"1\",
      \"secType\": \"wpa3saewpa2psk\",
      \"wpapskAuth\": \"aes\",
      \"wpapskPwd\": \"$SENHA_WIFI\"
    }
  }" > /dev/null

# CRIA SSID 5G
echo "Criando SSID $SSID na banda 5G..."
curl -s -b cookies.txt -X POST http://$AP_IP/goform/modules \
  -H "Content-Type: application/json" \
  -H "X-Requested-With: XMLHttpRequest" \
  -d "{
    \"wifiBasicSetIndoor\": {
      \"radio\": \"5G\",
      \"ssidIndex\": \"1\",
      \"ssid\": \"$SSID\",
      \"ssidEn\": true,
      \"broadcastSsid\": true,
      \"guestEn\": false,
      \"maxClientNum\": \"128\",
      \"ssidEncode\": \"utf-8\"
    },
    \"apSecuritySet\": {
      \"radio\": \"5G\",
      \"ssidIndex\": \"1\",
      \"secType\": \"wpa3saewpa2psk\",
      \"wpapskAuth\": \"aes\",
      \"wpapskPwd\": \"$SENHA_WIFI\"
    }
  }" > /dev/null

echo "✅ SSID criado nas duas bandas com sucesso."
