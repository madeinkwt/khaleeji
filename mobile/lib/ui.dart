import 'package:material_ui/material_ui.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:provider/provider.dart';

import 'state.dart';

/// Brand colours. Deep gulf navy, bright azure, soft sky; no green anywhere.
class K {
  static const navy = Color(0xFF0F2C4F);
  static const navy2 = Color(0xFF173D69);
  static const ink = Color(0xFF1F3B5C);
  static const gulf = Color(0xFF3A6EA5);
  static const azure = Color(0xFF2F9BE8);
  static const azureLight = Color(0xFF5DB5F2);
  static const sky = Color(0xFF8EC1E6);
  static const mist = Color(0xFFD6E6F3);
  static const ice = Color(0xFFF3F8FC);
  static const page = Color(0xFFF5F9FC);
  static const border = Color(0xFFE6EFF8);
  static const tintBg = Color(0xFFE8F3FC);
  static const muted = Color(0xFF4F6B86);
  static const muted2 = Color(0xFF6B829A);
  static const line = Color(0xFFE3EEF8);
  static const tabOff = Color(0xFFB7D3EA);
  static const warn = Color(0xFFC0573E);
  static const whatsapp = Color(0xFF1FAF5A);
}

String money(dynamic v) => (v is num ? v : num.tryParse('$v') ?? 0).toStringAsFixed(3);

AppState st(BuildContext c) => Provider.of<AppState>(c, listen: false);
String t(BuildContext c, String key) => Provider.of<AppState>(c).t(key);

/// Light page with soft sky washes in the corners.
class WaterBackground extends StatelessWidget {
  const WaterBackground({super.key, required this.child});
  final Widget child;
  @override
  Widget build(BuildContext context) => DecoratedBox(
        decoration: const BoxDecoration(color: K.page),
        child: DecoratedBox(
          decoration: const BoxDecoration(
            gradient: RadialGradient(center: Alignment(1, -1), radius: 1.1, colors: [Color(0x295DB5F2), Color(0x005DB5F2)]),
          ),
          child: child,
        ),
      );
}

/// Soft sky "stage" that product photos sit on.
const stageGradient = RadialGradient(
  center: Alignment(0, 1),
  radius: 1.2,
  colors: [Color(0xFFCFE6F8), Color(0xFFE7F2FC), Color(0xFFF4F9FE)],
  stops: [0, .55, 1],
);

/// Navy promo surface used for the home hero and banners.
const navyGradient = RadialGradient(
  center: Alignment(.8, -.6),
  radius: 1.3,
  colors: [Color(0xFF2F7FC4), K.navy2, K.navy],
  stops: [0, .45, 1],
);

/// Branded water-drop loading animation.
class LoadingMark extends StatelessWidget {
  const LoadingMark({super.key, this.size = 72});
  final double size;
  @override
  Widget build(BuildContext context) => Image.asset('assets/loading.gif', width: size, height: size, gaplessPlayback: true);
}

/// Card surface: white (or light blue when [tint]) with a soft border and shadow.
class Glass extends StatelessWidget {
  const Glass({super.key, required this.child, this.padding = const EdgeInsets.all(16), this.radius = 18, this.tint = false, this.onTap});
  final Widget child;
  final EdgeInsetsGeometry padding;
  final double radius;
  final bool tint;
  final VoidCallback? onTap;
  @override
  Widget build(BuildContext context) {
    final box = Container(
      padding: padding,
      decoration: BoxDecoration(
        color: tint ? K.tintBg : Colors.white,
        borderRadius: BorderRadius.circular(radius),
        border: Border.all(color: tint ? const Color(0xFFDCEBF8) : K.border),
        boxShadow: [BoxShadow(color: K.azure.withValues(alpha: .07), blurRadius: 16, offset: const Offset(0, 4))],
      ),
      child: child,
    );
    if (onTap == null) return box;
    return GestureDetector(onTap: onTap, behavior: HitTestBehavior.opaque, child: box);
  }
}

/// Glossy azure button.
class BlueButton extends StatelessWidget {
  const BlueButton({super.key, required this.label, this.onPressed, this.icon, this.small = false, this.ghost = false, this.busy = false, this.color});
  final String label;
  final Color? color;
  final VoidCallback? onPressed;
  final IconData? icon;
  final bool small;
  final bool ghost;
  final bool busy;
  @override
  Widget build(BuildContext context) {
    final enabled = onPressed != null && !busy;
    return Opacity(
      opacity: enabled ? 1 : .55,
      child: GestureDetector(
        onTap: enabled ? onPressed : null,
        child: Container(
          height: small ? 36 : 50,
          padding: EdgeInsets.symmetric(horizontal: small ? 16 : 22),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(999),
            gradient: ghost || color != null ? null : const LinearGradient(begin: Alignment.topCenter, end: Alignment.bottomCenter, colors: [K.azureLight, K.azure]),
            color: ghost ? Colors.white : color,
            border: ghost ? Border.all(color: K.border) : null,
            boxShadow: [BoxShadow(color: (color ?? K.azure).withValues(alpha: ghost ? .10 : .35), blurRadius: 16, offset: const Offset(0, 6))],
          ),
          child: Row(mainAxisSize: MainAxisSize.min, mainAxisAlignment: MainAxisAlignment.center, children: [
            if (busy)
              SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: ghost ? K.azure : Colors.white))
            else ...[
              if (icon != null) ...[Icon(icon, size: small ? 16 : 20, color: ghost ? K.azure : Colors.white), const SizedBox(width: 8)],
              Text(label, style: TextStyle(color: ghost ? K.gulf : Colors.white, fontWeight: FontWeight.w700, fontSize: small ? 12 : 15)),
            ],
          ]),
        ),
      ),
    );
  }
}

/// Small round azure icon button (add to cart, +/-).
class RoundIcon extends StatelessWidget {
  const RoundIcon(this.icon, {super.key, this.onTap, this.size = 36, this.soft = false});
  final IconData icon;
  final VoidCallback? onTap;
  final double size;
  final bool soft;
  @override
  Widget build(BuildContext context) => GestureDetector(
        onTap: onTap,
        child: Container(
          width: size,
          height: size,
          decoration: BoxDecoration(
            shape: BoxShape.circle,
            gradient: soft ? null : const LinearGradient(begin: Alignment.topCenter, end: Alignment.bottomCenter, colors: [K.azureLight, K.azure]),
            color: soft ? K.tintBg : null,
            boxShadow: [BoxShadow(color: K.azure.withValues(alpha: soft ? .1 : .35), blurRadius: 12, offset: const Offset(0, 4))],
          ),
          child: Icon(icon, size: size * .5, color: soft ? K.azure : Colors.white),
        ),
      );
}

class Pill extends StatelessWidget {
  const Pill(this.text, {super.key, this.off = false, this.bad = false});
  final String text;
  final bool off;
  final bool bad;
  @override
  Widget build(BuildContext context) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
        decoration: BoxDecoration(
          color: bad ? K.warn.withValues(alpha: .12) : off ? K.mist : K.azure.withValues(alpha: .14),
          borderRadius: BorderRadius.circular(10),
        ),
        child: Text(text, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: bad ? K.warn : off ? K.muted2 : K.gulf)),
      );
}

class SectionTitle extends StatelessWidget {
  const SectionTitle(this.title, {super.key, this.action, this.onAction});
  final String title;
  final String? action;
  final VoidCallback? onAction;
  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.only(top: 4, bottom: 2),
        child: Row(children: [
          Expanded(child: Text(title, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: K.navy))),
          if (action != null)
            GestureDetector(onTap: onAction, child: Text(action!, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: K.azure))),
        ]),
      );
}

/// Screen header: back/lang button, title, cart button.
class TopBar extends StatelessWidget implements PreferredSizeWidget {
  const TopBar({super.key, this.title, this.showCart = true, this.showBack, this.showBell = false});
  final String? title;
  final bool showCart;
  final bool? showBack;
  final bool showBell;
  @override
  Size get preferredSize => const Size.fromHeight(64);
  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    final canPop = showBack ?? Navigator.of(context).canPop();
    return SafeArea(
      bottom: false,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 10, 16, 6),
        child: Row(children: [
          canPop
              ? _CircleBtn(icon: Directionality.of(context) == TextDirection.rtl ? Icons.arrow_forward_ios_rounded : Icons.arrow_back_ios_new_rounded, onTap: () => Navigator.of(context).pop())
              : showBell
                  ? _CircleBtn(icon: Icons.notifications_rounded, badge: s.unread, onTap: () => Navigator.of(context).pushNamed('/notifications'))
                  : _CircleBtn(icon: Icons.language_rounded, onTap: () => s.setLang(s.lang == 'ar' ? 'en' : 'ar')),
          Expanded(
            child: title != null
                ? Text(title!, textAlign: TextAlign.center, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700, color: K.gulf))
                : Row(mainAxisAlignment: MainAxisAlignment.center, children: [
                    const Logo(size: 28),
                    const SizedBox(width: 6),
                    Text(s.t('brand'), style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: K.navy)),
                  ]),
          ),
          if (showCart)
            _CircleBtn(icon: Icons.shopping_cart_rounded, badge: s.cartCount, onTap: () => Navigator.of(context).pushNamed('/cart'))
          else
            const SizedBox(width: 44),
        ]),
      ),
    );
  }
}

class _CircleBtn extends StatelessWidget {
  const _CircleBtn({required this.icon, this.onTap, this.badge = 0});
  final IconData icon;
  final VoidCallback? onTap;
  final int badge;
  @override
  Widget build(BuildContext context) => GestureDetector(
        onTap: onTap,
        child: Stack(clipBehavior: Clip.none, children: [
          Glass(padding: EdgeInsets.zero, radius: 22, child: SizedBox(width: 44, height: 44, child: Icon(icon, color: K.azure, size: 22))),
          if (badge > 0)
            PositionedDirectional(
              top: -3,
              end: -3,
              child: Container(
                constraints: const BoxConstraints(minWidth: 18),
                height: 18,
                padding: const EdgeInsets.symmetric(horizontal: 5),
                decoration: BoxDecoration(color: K.azure, borderRadius: BorderRadius.circular(9)),
                alignment: Alignment.center,
                child: Text('$badge', style: const TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.w700)),
              ),
            ),
        ]),
      );
}

/// Pearl drop logo.
class Logo extends StatelessWidget {
  const Logo({super.key, this.size = 28});
  final double size;
  @override
  Widget build(BuildContext context) => SvgPicture.string(
        '<svg viewBox="0 0 100 100"><path d="M50 4C50 4 16 44 16 64a34 34 0 0 0 68 0C84 44 50 4 50 4Z" fill="#3A6EA5"/><circle cx="50" cy="64" r="15" fill="#FFF"/><circle cx="45" cy="59" r="4" fill="#F3F8FC"/></svg>',
        width: size,
        height: size,
      );
}

/// Product photo; falls back to the demo pack shot for its shape, or a flat azure silhouette when [flat].
class ProductArt extends StatelessWidget {
  const ProductArt({super.key, this.product, this.shape, this.height = 72, this.flat = false});
  final Map<String, dynamic>? product;
  final String? shape;
  final double height;
  final bool flat;

  static const demoShapes = {'bottle', 'gallon', 'carton'};

  static const _gallon =
      '<svg viewBox="0 0 64 80"><path d="M26 4h12v8h4a12 12 0 0 1 12 12v44a8 8 0 0 1-8 8H18a8 8 0 0 1-8-8V24a12 12 0 0 1 12-12h4z" fill="#2F9BE8"/><path d="M32 40s-5 5.5-5 8.8a5 5 0 0 0 10 0c0-3.3-5-8.8-5-8.8z" fill="#FFF"/></svg>';
  static const _bottle =
      '<svg viewBox="0 0 64 80"><path d="M27 2h10v8l4 6a6 6 0 0 1 1 3.4V72a6 6 0 0 1-6 6h-8a6 6 0 0 1-6-6V19.4a6 6 0 0 1 1-3.4l4-6z" fill="#2F9BE8"/><path d="M32 38s-3.5 3.9-3.5 6.2a3.5 3.5 0 0 0 7 0c0-2.3-3.5-6.2-3.5-6.2z" fill="#FFF"/></svg>';
  static const _carton =
      '<svg viewBox="0 0 80 80"><path d="M9 8h6v5l2 3v9h-10v-9l2-3z" fill="#2F9BE8"/><path d="M23 8h6v5l2 3v9h-10v-9l2-3z" fill="#2F9BE8"/><path d="M37 8h6v5l2 3v9h-10v-9l2-3z" fill="#2F9BE8"/><path d="M51 8h6v5l2 3v9h-10v-9l2-3z" fill="#2F9BE8"/><path d="M65 8h6v5l2 3v9h-10v-9l2-3z" fill="#2F9BE8"/><rect x="2" y="28" width="76" height="46" rx="8" fill="#2F9BE8"/><path d="M40 40s-5 5.5-5 8.8a5 5 0 0 0 10 0c0-3.3-5-8.8-5-8.8z" fill="#FFF"/></svg>';

  @override
  Widget build(BuildContext context) {
    final img = product?['image_url'] as String?;
    if (img != null && img.isNotEmpty) {
      return Image.network(img, height: height, fit: BoxFit.contain);
    }
    final s = shape ?? product?['shape'] ?? 'carton';
    if (!flat && demoShapes.contains(s)) {
      return Image.asset('assets/demo/$s.png', height: height, fit: BoxFit.contain);
    }
    return SvgPicture.string(s == 'gallon' ? _gallon : s == 'bottle' ? _bottle : _carton, height: height);
  }
}

/// Height a [ProductCard] needs, including the photo rising above the card; grids and horizontal lists size to this.
const productCardHeight = 246.0;

/// Product card: a background-free pack shot sits on top of the card and rises above its edge,
/// then name, pack, struck-through old price, price, round navy cart button, points.
class ProductCard extends StatelessWidget {
  const ProductCard({super.key, required this.product, this.width});
  final Map<String, dynamic> product;
  final double? width;

  static const _rise = 54.0;
  static const _artHeight = 100.0;

  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    final q = s.qty(product['id'] as int);
    final onOffer = product['old_price'] != null;
    return SizedBox(
      width: width,
      height: productCardHeight,
      child: Stack(clipBehavior: Clip.none, children: [
        Positioned.fill(
          top: _rise,
          child: Glass(
            radius: 22,
            padding: const EdgeInsets.fromLTRB(12, _artHeight - _rise + 6, 12, 8),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(product['name'] ?? '',
                  maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: K.navy, height: 1.3)),
              Text(product['pack'] ?? ' ', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 11.5, color: K.muted)),
              const Spacer(),
              Row(crossAxisAlignment: CrossAxisAlignment.end, children: [
                Expanded(
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, mainAxisSize: MainAxisSize.min, children: [
                    if (onOffer)
                      Row(children: [
                        Flexible(
                          child: Text('${money(product['old_price'])} ${s.t('kwd')}',
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(fontSize: 11, color: K.muted2, decoration: TextDecoration.lineThrough, decorationColor: K.warn, decorationThickness: 2)),
                        ),
                        const SizedBox(width: 5),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 1),
                          decoration: BoxDecoration(color: K.navy, borderRadius: BorderRadius.circular(999)),
                          child: Text(s.t('offer'), style: const TextStyle(color: Colors.white, fontSize: 9.5, fontWeight: FontWeight.w700)),
                        ),
                      ]),
                    Text('${money(product['price'])} ${s.t('kwd')}', style: const TextStyle(fontWeight: FontWeight.w800, color: K.navy2, fontSize: 15)),
                  ]),
                ),
                if (q == 0)
                  _NavyCart(onTap: () => s.setQty(product, 1))
                else
                  Row(children: [
                    RoundIcon(Icons.remove_rounded, size: 28, soft: true, onTap: () => s.setQty(product, q - 1)),
                    SizedBox(width: 22, child: Text('$q', textAlign: TextAlign.center, style: const TextStyle(fontWeight: FontWeight.w700))),
                    _NavyCart(icon: Icons.add_rounded, size: 28, onTap: () => s.setQty(product, q + 1)),
                  ]),
              ]),
              const Divider(color: K.line, height: 14),
              Row(mainAxisAlignment: MainAxisAlignment.center, children: [
                const Icon(Icons.water_drop_rounded, size: 12, color: K.azure),
                const SizedBox(width: 4),
                Text('${product['points']} ${s.t('pts')}', style: const TextStyle(fontSize: 11, color: K.muted)),
              ]),
            ]),
          ),
        ),
        Positioned(
          top: 0,
          left: 10,
          right: 10,
          height: _artHeight,
          child: Center(child: ProductArt(product: product, height: _artHeight)),
        ),
      ]),
    );
  }
}

class _NavyCart extends StatelessWidget {
  const _NavyCart({required this.onTap, this.icon = Icons.add_shopping_cart_rounded, this.size = 40});
  final VoidCallback onTap;
  final IconData icon;
  final double size;
  @override
  Widget build(BuildContext context) => GestureDetector(
        onTap: onTap,
        child: Container(
          width: size,
          height: size,
          decoration: BoxDecoration(
            shape: BoxShape.circle,
            color: K.navy2,
            boxShadow: [BoxShadow(color: K.navy.withValues(alpha: .25), blurRadius: 10, offset: const Offset(0, 4))],
          ),
          child: Icon(icon, size: size * .5, color: Colors.white),
        ),
      );
}

class EmptyState extends StatelessWidget {
  const EmptyState({super.key, required this.icon, required this.text, this.action, this.onAction});
  final IconData icon;
  final String text;
  final String? action;
  final VoidCallback? onAction;
  @override
  Widget build(BuildContext context) => Glass(
        padding: const EdgeInsets.symmetric(vertical: 30, horizontal: 16),
        child: Column(children: [
          Icon(icon, size: 48, color: K.azure),
          const SizedBox(height: 10),
          Text(text, textAlign: TextAlign.center, style: const TextStyle(color: K.muted)),
          if (action != null) ...[const SizedBox(height: 12), BlueButton(label: action!, onPressed: onAction, small: true)],
        ]),
      );
}

/// Labelled text field in the glass style.
class Field extends StatelessWidget {
  const Field({super.key, required this.label, required this.controller, this.keyboard, this.ltr = false, this.maxLines = 1, this.hint});
  final String label;
  final TextEditingController controller;
  final TextInputType? keyboard;
  final bool ltr;
  final int maxLines;
  final String? hint;
  @override
  Widget build(BuildContext context) => Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Text(label, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: K.muted)),
        const SizedBox(height: 6),
        TextField(
          controller: controller,
          keyboardType: keyboard,
          maxLines: maxLines,
          textDirection: ltr ? TextDirection.ltr : null,
          decoration: InputDecoration(hintText: hint),
        ),
      ]);
}

void toast(BuildContext context, String msg, {bool error = false}) {
  ScaffoldMessenger.of(context).showSnackBar(SnackBar(
    content: Text(msg, style: TextStyle(color: error ? K.warn : K.gulf, fontWeight: FontWeight.w700)),
    backgroundColor: Colors.white,
    behavior: SnackBarBehavior.floating,
    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
  ));
}

/// Standard screen: water background + optional top bar + scrollable padded body.
class Screen extends StatelessWidget {
  const Screen({super.key, this.title, required this.children, this.showCart = true, this.bottom, this.onRefresh, this.showBar = true, this.showBell = false});
  final String? title;
  final List<Widget> children;
  final bool showCart;
  final bool showBell;
  final Widget? bottom;
  final Future<void> Function()? onRefresh;
  final bool showBar;
  @override
  Widget build(BuildContext context) {
    Widget list = ListView(
      padding: EdgeInsets.fromLTRB(16, 8, 16, bottom != null ? 110 : 120),
      physics: const AlwaysScrollableScrollPhysics(),
      children: [for (final c in children) Padding(padding: const EdgeInsets.only(bottom: 14), child: c)],
    );
    if (onRefresh != null) list = RefreshIndicator(color: K.azure, onRefresh: onRefresh!, child: list);
    return Scaffold(
      backgroundColor: Colors.transparent,
      body: WaterBackground(
        child: Column(children: [
          if (showBar) TopBar(title: title, showCart: showCart, showBell: showBell),
          Expanded(child: list),
        ]),
      ),
      bottomNavigationBar: bottom == null ? null : SafeArea(child: Padding(padding: const EdgeInsets.fromLTRB(16, 0, 16, 12), child: bottom)),
    );
  }
}

/// Loads data once and shows a spinner / error with retry.
class Loader<T> extends StatefulWidget {
  const Loader({super.key, required this.load, required this.builder});
  final Future<T> Function() load;
  final Widget Function(BuildContext, T, Future<void> Function() reload) builder;
  @override
  State<Loader<T>> createState() => _LoaderState<T>();
}

class _LoaderState<T> extends State<Loader<T>> {
  late Future<T> _f = widget.load();
  Future<void> reload() async {
    final f = widget.load();
    setState(() => _f = f);
    await f;
  }

  @override
  Widget build(BuildContext context) => FutureBuilder<T>(
        future: _f,
        builder: (c, snap) {
          if (snap.hasError) {
            return Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: EmptyState(icon: Icons.wifi_off_rounded, text: snap.error.toString(), action: t(c, 'retry'), onAction: reload),
              ),
            );
          }
          if (!snap.hasData) return const Center(child: LoadingMark());
          return widget.builder(c, snap.data as T, reload);
        },
      );
}
