import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';
import 'package:flutter_localizations/flutter_localizations.dart' show GlobalWidgetsLocalizations;
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';

import 'screens/account.dart';
import 'screens/auth.dart';
import 'screens/cart.dart';
import 'screens/coupons.dart';
import 'screens/home.dart';
import 'screens/notices.dart';
import 'screens/orders.dart';
import 'state.dart';
import 'ui.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  SystemChrome.setSystemUIOverlayStyle(const SystemUiOverlayStyle(statusBarColor: Colors.transparent, statusBarIconBrightness: Brightness.dark));
  final state = AppState();
  await state.init();
  runApp(ChangeNotifierProvider.value(value: state, child: const KhaleejiApp()));
}

class KhaleejiApp extends StatelessWidget {
  const KhaleejiApp({super.key});

  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    final ar = s.lang == 'ar';
    final base = ar ? GoogleFonts.almaraiTextTheme() : GoogleFonts.readexProTextTheme();
    return MaterialApp(
      title: s.t('brand'),
      debugShowCheckedModeBanner: false,
      locale: Locale(s.lang),
      supportedLocales: const [Locale('ar'), Locale('en')],
      localizationsDelegates: const [GlobalMaterialLocalizations.delegate, GlobalWidgetsLocalizations.delegate],
      theme: ThemeData(
        useMaterial3: true,
        scaffoldBackgroundColor: K.page,
        colorScheme: ColorScheme.fromSeed(seedColor: K.azure, primary: K.azure, secondary: K.navy, surface: K.page),
        textTheme: base.apply(bodyColor: K.ink, displayColor: K.navy),
        inputDecorationTheme: InputDecorationTheme(
          filled: true,
          fillColor: K.page,
          contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
          border: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: const BorderSide(color: K.border)),
          enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: const BorderSide(color: K.border)),
          focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: const BorderSide(color: K.sky, width: 1.5)),
        ),
        switchTheme: SwitchThemeData(
          thumbColor: const WidgetStatePropertyAll(Colors.white),
          trackColor: WidgetStateProperty.resolveWith((st) => st.contains(WidgetState.selected) ? K.azure : K.mist),
          trackOutlineColor: const WidgetStatePropertyAll(Colors.transparent),
        ),
      ),
      home: const Shell(),
      onGenerateRoute: (settings) {
        final args = settings.arguments;
        Widget page;
        switch (settings.name) {
          case '/login':
            page = const LoginScreen();
          case '/cart':
            page = const CartScreen();
          case '/checkout':
            page = const CheckoutScreen();
          case '/order':
            page = OrderScreen(number: args as String);
          case '/wallet':
            page = const WalletScreen();
          case '/points':
            page = const PointsScreen();
          case '/addresses':
            page = const AddressesScreen();
          case '/packages':
            page = const PackagesScreen();
          case '/subscriptions':
            page = const SubscriptionsScreen();
          case '/faq':
            page = const FaqScreen();
          case '/offers':
            page = const OffersScreen();
          case '/notifications':
            page = const NotificationsScreen();
          case '/terms':
            page = const TermsScreen();
          case '/profile':
            page = const ProfileScreen();
          default:
            page = const Shell();
        }
        return MaterialPageRoute(builder: (_) => page, settings: settings);
      },
    );
  }
}

/// Main tabs with the floating glass tab bar.
class Shell extends StatefulWidget {
  const Shell({super.key});
  static final GlobalKey<ShellState> shellKey = GlobalKey<ShellState>();
  @override
  State<Shell> createState() => ShellState();
}

class ShellState extends State<Shell> {
  int index = 0;

  void go(int i) => setState(() => index = i);

  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    final tabs = [
      HomeTab(onShop: () => go(1), onCoupons: () => go(2)),
      const ShopTab(),
      const CouponsTab(),
      const OrdersTab(),
      const AccountTab(),
    ];
    final items = [
      (Icons.home_rounded, s.t('home')),
      (Icons.shopping_bag_rounded, s.t('shop')),
      (Icons.confirmation_number_rounded, s.t('coupons')),
      (Icons.receipt_long_rounded, s.t('my_orders')),
      (Icons.person_rounded, s.t('account')),
    ];
    return Scaffold(
      extendBody: true,
      backgroundColor: K.page,
      body: IndexedStack(index: index, children: tabs),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(12, 0, 12, 10),
          child: Container(
                padding: const EdgeInsets.symmetric(vertical: 6, horizontal: 4),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(30),
                  border: Border.all(color: K.border),
                  boxShadow: [BoxShadow(color: K.azure.withValues(alpha: .10), blurRadius: 20, offset: const Offset(0, 6))],
                ),
                child: Row(mainAxisAlignment: MainAxisAlignment.spaceAround, children: [
                  for (var i = 0; i < items.length; i++)
                    GestureDetector(
                      onTap: () => go(i),
                      behavior: HitTestBehavior.opaque,
                      child: Container(
                        padding: const EdgeInsets.symmetric(vertical: 6, horizontal: 10),
                        constraints: const BoxConstraints(minWidth: 58),
                        decoration: BoxDecoration(
                          color: index == i ? K.azure.withValues(alpha: .14) : null,
                          borderRadius: BorderRadius.circular(16),
                        ),
                        child: Column(mainAxisSize: MainAxisSize.min, children: [
                          Icon(items[i].$1, color: index == i ? K.azure : K.tabOff, size: 24),
                          const SizedBox(height: 2),
                          Text(items[i].$2,
                              style: TextStyle(fontSize: 10, color: index == i ? K.gulf : K.muted2, fontWeight: index == i ? FontWeight.w700 : FontWeight.w400)),
                        ]),
                      ),
                    ),
                ]),
              ),
        ),
      ),
    );
  }
}
