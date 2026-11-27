#!/usr/bin/env bash
# Build minimal do APK ZBIZ+ (WebView) sem Gradle.
# Requer: ANDROID_HOME com platforms;android-34 e build-tools;35.0.0, JDK 17.
set -euo pipefail

cd "$(dirname "$0")"

if [ -n "${ANDROID_HOME:-}" ] && [ -d "${ANDROID_HOME:-}" ]; then
  SDK="$ANDROID_HOME"
elif [ -d "$HOME/Android/Sdk" ]; then
  SDK="$HOME/Android/Sdk"
else
  SDK="$HOME/android-sdk"
fi

if ! command -v javac >/dev/null 2>&1 && [ -x "$HOME/.local/zbiz-android/jdk/bin/javac" ]; then
  export JAVA_HOME="$HOME/.local/zbiz-android/jdk"
  export PATH="$JAVA_HOME/bin:$PATH"
fi

if [ -d "$SDK/build-tools/35.0.0" ]; then
  BT="$SDK/build-tools/35.0.0"
elif [ -d "$SDK/build-tools/36.0.0" ]; then
  BT="$SDK/build-tools/36.0.0"
else
  BT="$SDK/build-tools/34.0.0"
fi
PLATFORM="$SDK/platforms/android-34/android.jar"
OUT=build
KEYSTORE="${KEYSTORE:-$HOME/zbiz-release.keystore}"
KS_PASS="${KS_PASS:-zbizplus2026}"

APP_URL="${APP_URL:-http://146.235.224.99/zbiz_plus/login}"
echo "🌐 URL da aplicação: $APP_URL"
echo "🔧 Android SDK: $SDK"

rm -rf "$OUT" && mkdir -p "$OUT/gen" "$OUT/classes" "$OUT/dex" "$OUT/src"
cp -r src/. "$OUT/src/"
find "$OUT/src" -name '*.java' -exec sed -i "s#__APP_URL__#${APP_URL}#g" {} +

echo "🎨 Compilando recursos..."
"$BT/aapt2" compile --dir res -o "$OUT/res.zip"
"$BT/aapt2" link -I "$PLATFORM" --manifest AndroidManifest.xml \
  -o "$OUT/unsigned.apk" --java "$OUT/gen" "$OUT/res.zip" --auto-add-overlay

echo "☕ Compilando Java..."
javac -source 1.8 -target 1.8 -Xlint:-options -classpath "$PLATFORM" -d "$OUT/classes" \
  $(find "$OUT/src" "$OUT/gen" -name '*.java')

echo "🧩 Convertendo para DEX..."
"$BT/d8" --release --min-api 24 --lib "$PLATFORM" --output "$OUT/dex" $(find "$OUT/classes" -name '*.class')
(cd "$OUT/dex" && zip -q -u ../unsigned.apk classes.dex)

echo "📐 Alinhando..."
"$BT/zipalign" -f -p 4 "$OUT/unsigned.apk" "$OUT/aligned.apk"

if [ ! -f "$KEYSTORE" ]; then
  echo "🔑 Gerando keystore de release..."
  keytool -genkeypair -keystore "$KEYSTORE" -storepass "$KS_PASS" -keypass "$KS_PASS" \
    -alias zbiz -keyalg RSA -keysize 2048 -validity 10000 \
    -dname "CN=ZBIZ Plus, O=Fdsmultiservices, L=Maputo, C=MZ"
fi

echo "✍️ Assinando..."
"$BT/apksigner" sign --ks "$KEYSTORE" --ks-pass "pass:$KS_PASS" --key-pass "pass:$KS_PASS" \
  --out "$OUT/zbiz-plus.apk" "$OUT/aligned.apk"
"$BT/apksigner" verify --verbose "$OUT/zbiz-plus.apk"
echo "✅ APK pronto: $(pwd)/$OUT/zbiz-plus.apk"
