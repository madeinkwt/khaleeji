# Khaleeji mobile app (Flutter)

iPhone and Android app for the Khaleeji website, built on the `/api/v1` API (see `../docs/API.md`). The server address is set at build time with `API_BASE` (default `https://water.nrunited.com`).

## Run
```
flutter pub get
flutter run                                   # talks to https://water.nrunited.com
flutter run --dart-define=API_BASE=http://10.0.2.2:8000   # local Laravel from the Android emulator
```

## Build
- Android: `flutter build apk --release` or `flutter build appbundle` for Google Play. GitHub Actions builds the APK on every push to `mobile/` (workflow "Mobile app", artifact `khaleeji-android-apk`).
- iOS: the "TestFlight" GitHub Actions workflow builds, signs and uploads (see below). Locally, open `ios/Runner.xcworkspace` in Xcode on a Mac, set the team, then Archive.

Release signing for Android and the store listings are not set up yet.

## TestFlight
One-time setup:
1. Apple Developer Program membership for the account that will own the app.
2. In [App Store Connect](https://appstoreconnect.apple.com) > Apps, create the app with its bundle id (`com.khaleeji.water`; the bundle id can't be changed after the first upload).
3. In App Store Connect > Users and Access > Integrations > App Store Connect API, create a Team key with the **Admin** role (cloud signing needs it) and download the `.p8` file.
4. In GitHub > Settings > Secrets and variables > Actions add:
   - secrets `APPLE_TEAM_ID` (Membership details page), `ASC_KEY_ID`, `ASC_ISSUER_ID`, and `ASC_KEY_P8` (the full text of the `.p8` file). The longer `APP_STORE_CONNECT_*` names also work;
   - optional variables `API_BASE` (server address, e.g. the final domain) and `IOS_BUNDLE_ID` (if not `com.khaleeji.water`).

Then run Actions > TestFlight > Run workflow, or push a tag like `ios-v1.0.0`. The build number is the workflow run number; the version is `version:` in `pubspec.yaml`. After Apple processes the build, add testers in App Store Connect > TestFlight. Internal testers (up to 100 team members) can install right away; external testers need a short Beta App Review, and the reviewer can log in with the demo code 1234 while `OTP_PROVIDER=demo` (the default).

## Moving to another domain
Set `APP_URL` in the server's `.env`, then set the GitHub variable `API_BASE` to the new address and rebuild the apps. Builds already installed keep calling the old address, so keep the old domain serving the same site (not a redirect, which drops POST requests) until users have updated.

## Structure
- `lib/api.dart`: the JSON client. Every request sends the token and `Accept-Language`.
- `lib/state.dart`: login session, language and cart. The cart is stored on the phone.
- `lib/ui.dart`: brand colours, glass cards, product art and product cards.
- `lib/screens/`:
  - auth: OTP login
  - home: home and shop
  - cart: cart, checkout and payment methods
  - pay: the payment web view
  - orders
  - account: wallet, points, addresses, packages, subscriptions and FAQ
  - coupons
  - mosques

Payments with KNET, card or Apple Pay open the server's payment page in a web view. The web view closes when the page reaches `/pay/app/{uuid}/done`.
