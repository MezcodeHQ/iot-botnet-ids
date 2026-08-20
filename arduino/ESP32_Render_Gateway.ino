#include <WiFi.h>
#include <HTTPClient.h>
#include <WiFiClientSecure.h>

// EDIT THESE
const char* WIFI_SSID = "YOUR_WIFI";
const char* WIFI_PASSWORD = "YOUR_PASSWORD";
const char* RENDER_BASE_URL = "https://YOUR-SERVICE.onrender.com";
const char* API_KEY = "COPY_RENDER_DEVICE_API_KEY_HERE";

void postJson(const String& path,const String& json){
  if(WiFi.status()!=WL_CONNECTED)return;
  WiFiClientSecure client; client.setInsecure(); // FYP testing; use CA validation for production
  HTTPClient http; String url=String(RENDER_BASE_URL)+path;
  http.setConnectTimeout(10000); http.setTimeout(15000);
  if(!http.begin(client,url))return;
  http.addHeader("Content-Type","application/json");
  http.addHeader("X-API-Key",API_KEY);
  int code=http.POST(json);
  Serial.printf("[RENDER] %s -> HTTP %d\n",url.c_str(),code);
  if(code>0) Serial.println(http.getString());
  http.end();
}
void setup(){
  Serial.begin(115200); WiFi.mode(WIFI_STA); WiFi.begin(WIFI_SSID,WIFI_PASSWORD);
  while(WiFi.status()!=WL_CONNECTED){delay(500);Serial.print(".");}
  Serial.printf("\nConnected: %s\n",WiFi.localIP().toString().c_str());
}
void loop(){
  static unsigned long last=0;
  if(millis()-last>30000){last=millis();
    String j="{\"gateway_id\":\"GW-ESP32-01\",\"ip\":\""+WiFi.localIP().toString()+"\",\"rssi\":"+String(WiFi.RSSI())+",\"free_heap\":"+String(ESP.getFreeHeap())+",\"sd_ok\":true}";
    postJson("/api/heartbeat.php",j);
  }
}
