# ReceiptOCRScanner Frontend

Vue 3 + Vite + Quasar + Capacitor mobile application for the ReceiptOCRScanner.

## Tech Stack

- **Framework**: Vue 3 with `<script setup>` SFCs
- **Build Tool**: Vite
- **UI Framework**: Quasar
- **Mobile Platform**: Ionic Capacitor
- **State Management**: Pinia
- **Routing**: Vue Router

## Prerequisites

### For Web Development
- Node.js (v16 or higher)
- npm or yarn

### For Android Build
- JDK 21 (full JDK, not JRE)
- Android SDK
- Gradle (included in Android project)

## Development Setup

### Install Dependencies
```bash
npm install
```

### Run Development Server
```bash
npm run dev
```

The app will be available at `http://localhost:5173`

### Build for Production
```bash
npm run build
```

## Building Android APK

### 1. Prerequisites Installation

#### Install JDK 21 (Arch Linux)
```bash
sudo pacman -S jdk21-openjdk
```

#### Install Android SDK
Download and install [Android Studio](https://developer.android.com/studio) or install the Android SDK command-line tools.

### 2. Add Android Platform

If not already added:
```bash
npx cap add android
```

### 3. Configure Android Build

Create `android/local.properties` with your Android SDK path:
```properties
sdk.dir=/path/to/your/Android/Sdk
```

Create or update `android/gradle.properties`:
```properties
org.gradle.java.home=/usr/lib/jvm/java-21-openjdk
android.useAndroidX=true
android.enableJetifier=true
```

### 4. Build the APK

```bash
# Build web assets
npm run build

# Sync with Capacitor
npx cap sync android

# Build debug APK
cd android
./gradlew assembleDebug
```

The APK will be located at:
```
android/app/build/outputs/apk/debug/app-debug.apk
```

### 5. Build Release APK (for Production)

First, generate a signing key:
```bash
keytool -genkey -v -keystore my-release-key.keystore -alias my-key-alias -keyalg RSA -keysize 2048 -validity 10000
```

Configure signing in `android/app/build.gradle`, then build:
```bash
cd android
./gradlew assembleRelease
```

## Installing on Android Device

### Via ADB (Android Debug Bridge)
```bash
adb install android/app/build/outputs/apk/debug/app-debug.apk
```

### Manual Installation
1. Copy the APK file to your Android device
2. Enable "Install from Unknown Sources" in device settings
3. Open the APK file and install

## Project Structure

```
frontend/
├── src/
│   ├── components/      # Reusable Vue components
│   ├── layouts/         # Layout components (MainLayout, AuthLayout)
│   ├── views/           # Page views (SetupView, LoginView, HomeView)
│   ├── router/          # Vue Router configuration
│   ├── stores/          # Pinia stores
│   ├── App.vue          # Root component
│   └── main.js          # Application entry point
├── android/             # Capacitor Android platform
├── public/              # Static assets
├── capacitor.config.json # Capacitor configuration
└── vite.config.js       # Vite configuration
```

## Capacitor Configuration

App ID: `com.receiptocrscanner.app`  
App Name: `ReceiptOCRScanner`  
Web Directory: `dist`

See [capacitor.config.json](capacitor.config.json) for full configuration.

## Troubleshooting

### Build Issues

**Java Version Compatibility**
- Ensure you have JDK 21 (not JRE) installed
- Verify `gradle.properties` points to the correct JDK path

**AndroidX Dependencies**
- Make sure `android.useAndroidX=true` is set in `gradle.properties`

**SDK Location Not Found**
- Create `android/local.properties` with your Android SDK path
- The file should contain: `sdk.dir=/path/to/your/Android/Sdk`

## Learn More

- [Vue 3 Documentation](https://vuejs.org/)
- [Vite Documentation](https://vitejs.dev/)
- [Quasar Documentation](https://quasar.dev/)
- [Capacitor Documentation](https://capacitorjs.com/)
