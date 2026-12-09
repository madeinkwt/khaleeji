# Khaleeji mobile app (Flutter)

iPhone and Android app for water.nrunited.com, built on the `/api/v1` API (see `../docs/API.md`).

## Run
```
flutter pub get
flutter run                                   # talks to https://water.nrunited.com
flutter run --dart-define=API_BASE=http://10.0.2.2:8000   # local Laravel from the Android emulator
```

## Build
- Android: `flutter build apk --release` or `flutter build appbundle` for Google Play. GitHub Actions builds the APK on every push to `mobile/` (workflow "Mobile app", artifact `khaleeji-android-apk`).
- iOS: open `ios/Runner.xcworkspace` in Xcode on a Mac, set the team, then Archive. An Apple Developer account is needed for TestFlight and the App Store.

Release signing for Android, the bundle id `com.nrunited.khaleeji` and the store listings are not set up yet.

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
