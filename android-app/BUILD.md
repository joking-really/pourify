# How to Build the Android Application

This document provides instructions on how to build the Android application from the generated source code.

## Prerequisites

- Android Studio or the Android SDK installed on your machine.
- A configured Java Development Kit (JDK).

## Building the Application

1.  **Open the Android Project:**
    Open Android Studio and select "Open an existing Android Studio project". Navigate to the `android-app/android` directory within this repository and select it.

2.  **Sync Gradle:**
    Android Studio will automatically sync the Gradle project. This may take a few minutes.

3.  **Build the APK:**
    Once the Gradle sync is complete, you can build the application.
    - Go to "Build" > "Build Bundle(s) / APK(s)" > "Build APK(s)".
    - Android Studio will build the application, and you will receive a notification when it's complete.

4.  **Locate the APK:**
    The generated APK file will be located in the `android-app/android/app/build/outputs/apk/debug` directory. You can install this APK on an Android device or emulator.

## Building from the Command Line

Alternatively, you can build the application from the command line:

1.  **Navigate to the Android project directory:**
    ```bash
    cd android-app/android
    ```

2.  **Build the debug APK:**
    ```bash
    ./gradlew assembleDebug
    ```

3.  **Locate the APK:**
    The generated APK will be in the same location as mentioned above: `android-app/android/app/build/outputs/apk/debug`.

## Release Build

For a release build, you will need to create a signing key and configure the Gradle build script with the signing information. Please refer to the official Android documentation for more information on signing your application.
