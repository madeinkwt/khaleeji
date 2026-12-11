import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'api.dart';
import 'strings.dart';

/// Session, language and cart. The cart is kept on the phone and sent with each quote/order.
class AppState extends ChangeNotifier {
  final Api api = Api();
  SharedPreferences? _prefs;

  String lang = 'ar';
  Map<String, dynamic>? user;
  Map<String, dynamic> config = {};

  /// product id -> quantity
  final Map<int, int> cart = {};

  /// product id -> product json, so the cart can show names and prices
  final Map<int, Map<String, dynamic>> products = {};

  /// 'home' or 'mosque'
  String destination = 'home';
  Map<String, dynamic>? mosque;

  bool get loggedIn => api.token != null;
  int unread = 0;

  void setUnread(int n) {
    if (unread == n) return;
    unread = n;
    notifyListeners();
  }
  int get cartCount => cart.values.fold(0, (a, b) => a + b);
  String t(String key) => tr(key, lang);

  /// Login code channels the server offers ('whatsapp', 'sms'), first is the default.
  List<String> get otpChannels {
    final c = config['otp_channels'];
    return c is List && c.isNotEmpty ? c.map((e) => '$e').toList() : const ['sms'];
  }

  Future<void> init() async {
    _prefs = await SharedPreferences.getInstance();
    lang = _prefs!.getString('lang') ?? 'ar';
    api.lang = lang;
    api.token = _prefs!.getString('token');
    api.onUnauthorized = () {
      if (api.token != null) logout();
    };
    final saved = _prefs!.getString('cart');
    if (saved != null) {
      final m = jsonDecode(saved) as Map<String, dynamic>;
      m.forEach((k, v) => cart[int.parse(k)] = v as int);
      final p = _prefs!.getString('cart_products');
      if (p != null) {
        (jsonDecode(p) as Map<String, dynamic>).forEach((k, v) => products[int.parse(k)] = Map<String, dynamic>.from(v));
      }
    }
    try {
      config = await api.get('/config');
      if (loggedIn) await refreshUser();
    } catch (_) {}
  }

  Future<void> refreshUser() async {
    final r = await api.get('/me');
    user = Map<String, dynamic>.from(r['data']);
    notifyListeners();
  }

  Future<void> setLang(String l) async {
    lang = l;
    api.lang = l;
    await _prefs?.setString('lang', l);
    if (loggedIn) {
      try {
        await api.patch('/me', {'locale': l});
      } catch (_) {}
    }
    notifyListeners();
  }

  Future<void> loggedInWith(String token, Map<String, dynamic> u) async {
    api.token = token;
    user = u;
    await _prefs?.setString('token', token);
    notifyListeners();
  }

  Future<void> logout() async {
    final hadToken = api.token != null;
    if (hadToken) {
      try {
        await api.post('/auth/logout');
      } catch (_) {}
    }
    api.token = null;
    user = null;
    unread = 0;
    await _prefs?.remove('token');
    notifyListeners();
  }

  int qty(int productId) => cart[productId] ?? 0;

  void setQty(Map<String, dynamic> product, int q) {
    final id = product['id'] as int;
    products[id] = product;
    if (q <= 0) {
      cart.remove(id);
    } else {
      cart[id] = q.clamp(1, 999);
    }
    _saveCart();
    notifyListeners();
  }

  void clearCart() {
    cart.clear();
    _saveCart();
    notifyListeners();
  }

  void setDestination(String d, {Map<String, dynamic>? mosqueChoice}) {
    destination = d;
    if (mosqueChoice != null) mosque = mosqueChoice;
    notifyListeners();
  }

  List<Map<String, dynamic>> get cartItems =>
      cart.entries.map((e) => {'product_id': e.key, 'qty': e.value}).toList();

  void _saveCart() {
    _prefs?.setString('cart', jsonEncode(cart.map((k, v) => MapEntry('$k', v))));
    _prefs?.setString('cart_products',
        jsonEncode({for (final id in cart.keys) '$id': products[id]}));
  }
}
