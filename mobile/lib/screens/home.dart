import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../state.dart';
import '../ui.dart';
import 'mosques.dart';

Widget categoryIcon(String? name, {double size = 38}) => switch (name) {
      'gallon' => ProductArt(shape: 'gallon', height: size),
      'bottle' => ProductArt(shape: 'bottle', height: size),
      'carton' => ProductArt(shape: 'carton', height: size * .8),
      'tag' => Icon(Icons.local_offer_rounded, size: size, color: K.azure),
      _ => Icon(Icons.water_drop_rounded, size: size, color: K.azure),
    };

class HomeTab extends StatelessWidget {
  const HomeTab({super.key, required this.onShop});
  final VoidCallback onShop;

  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    return Loader<Map<String, dynamic>>(
      key: ValueKey('home-${s.lang}'),
      load: () => s.api.get('/home'),
      builder: (context, data, reload) {
        final banners = (data['banners'] as List).cast<Map<String, dynamic>>();
        final featured = (data['featured'] as List).cast<Map<String, dynamic>>();
        final cats = (data['categories'] as List).cast<Map<String, dynamic>>();
        final banner = banners.isNotEmpty ? banners.first : null;
        return Screen(onRefresh: reload, children: [
          Glass(
            tint: true,
            radius: 22,
            onTap: onShop,
            padding: const EdgeInsets.fromLTRB(18, 16, 18, 16),
            child: Row(children: [
              Expanded(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  if (banner?['tag'] != null) Text(banner!['tag'], style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: K.gulf)),
                  const SizedBox(height: 6),
                  Text(banner?['title'] ?? s.t('tagline'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800, height: 1.35)),
                  const SizedBox(height: 10),
                  BlueButton(label: banner?['button'] ?? s.t('order_now'), small: true, onPressed: onShop),
                ]),
              ),
              const ProductArt(shape: 'gallon', height: 86),
              const SizedBox(width: 2),
              const ProductArt(shape: 'carton', height: 60),
            ]),
          ),
          if (featured.isNotEmpty) ...[
            SectionTitle(s.t('best_sellers'), action: s.t('see_all'), onAction: onShop),
            SizedBox(
              height: 236,
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                itemCount: featured.length,
                separatorBuilder: (_, _) => const SizedBox(width: 12),
                itemBuilder: (_, i) => ProductCard(product: featured[i], width: 156),
              ),
            ),
          ],
          SectionTitle(s.t('categories')),
          GridView.count(
            crossAxisCount: 3,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            mainAxisSpacing: 10,
            crossAxisSpacing: 10,
            childAspectRatio: 1.05,
            children: [
              for (final c in cats)
                _Cat(icon: categoryIcon(c['icon']), label: c['name'], onTap: () {
                  ShopTab.pendingCategory = c['slug'];
                  onShop();
                }),
              _Cat(icon: const Icon(Icons.mosque_rounded, size: 38, color: K.azure), label: s.t('mosques'), onTap: () {
                s.setDestination('mosque');
                onShop();
              }),
              _Cat(icon: const Icon(Icons.calendar_month_rounded, size: 38, color: K.azure), label: s.t('packages'), onTap: () => Navigator.of(context).pushNamed('/packages')),
              _Cat(icon: const Icon(Icons.account_balance_wallet_rounded, size: 38, color: K.azure), label: s.t('wallet'), onTap: () => Navigator.of(context).pushNamed('/wallet')),
            ],
          ),
        ]);
      },
    );
  }
}

class _Cat extends StatelessWidget {
  const _Cat({required this.icon, required this.label, required this.onTap});
  final Widget icon;
  final String label;
  final VoidCallback onTap;
  @override
  Widget build(BuildContext context) => Glass(
        onTap: onTap,
        padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 4),
        child: Column(mainAxisAlignment: MainAxisAlignment.center, children: [
          SizedBox(height: 40, child: Center(child: icon)),
          const SizedBox(height: 8),
          Text(label, textAlign: TextAlign.center, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
        ]),
      );
}

class ShopTab extends StatefulWidget {
  const ShopTab({super.key});
  static String? pendingCategory;
  @override
  State<ShopTab> createState() => _ShopTabState();
}

class _ShopTabState extends State<ShopTab> {
  String? category;
  List<Map<String, dynamic>> categories = [];
  List<Map<String, dynamic>>? products;
  String? error;
  String? loadedKey;

  Future<void> load() async {
    final s = st(context);
    final key = '${s.lang}|${s.destination}|$category';
    loadedKey = key;
    try {
      final home = categories.isEmpty || !mounted ? await s.api.get('/home') : null;
      final r = await s.api.get('/products', {'category': category, 'mosque': s.destination == 'mosque' ? 1 : null});
      if (!mounted || loadedKey != key) return;
      setState(() {
        if (home != null) categories = (home['categories'] as List).cast<Map<String, dynamic>>();
        products = (r['data'] as List).cast<Map<String, dynamic>>();
        error = null;
      });
    } catch (e) {
      if (mounted) setState(() => error = '$e');
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    if (ShopTab.pendingCategory != null) {
      category = ShopTab.pendingCategory;
      ShopTab.pendingCategory = null;
    }
    final key = '${s.lang}|${s.destination}|$category';
    if (loadedKey != key) {
      products = null;
      if (loadedKey != null && loadedKey!.split('|').first != s.lang) categories = [];
      WidgetsBinding.instance.addPostFrameCallback((_) => load());
      loadedKey = key;
    }
    final w = MediaQuery.of(context).size.width;
    final cols = w > 900 ? 5 : w > 600 ? 3 : 2;
    return Screen(title: s.t('shop'), onRefresh: load, children: [
      Glass(
        padding: const EdgeInsets.all(4),
        child: Row(children: [
          _Seg(icon: Icons.home_rounded, label: s.t('to_home'), on: s.destination == 'home', onTap: () => s.setDestination('home')),
          _Seg(icon: Icons.mosque_rounded, label: s.t('to_mosque'), on: s.destination == 'mosque', onTap: () => s.setDestination('mosque')),
        ]),
      ),
      if (s.destination == 'mosque')
        Glass(
          onTap: () => pickMosque(context),
          child: Row(children: [
            const Icon(Icons.mosque_rounded, color: K.azure),
            const SizedBox(width: 12),
            Expanded(child: Text(s.mosque?['name'] ?? s.t('select_mosque'), style: const TextStyle(fontWeight: FontWeight.w700))),
            Text(s.t('change'), style: const TextStyle(color: K.azure, fontWeight: FontWeight.w700, fontSize: 13)),
          ]),
        ),
      SizedBox(
        height: 40,
        child: ListView(scrollDirection: Axis.horizontal, children: [
          _Chip(label: s.t('all'), on: category == null, onTap: () => setState(() => category = null)),
          for (final c in categories) _Chip(label: c['name'], on: category == c['slug'], onTap: () => setState(() => category = c['slug'])),
        ]),
      ),
      if (error != null)
        EmptyState(icon: Icons.wifi_off_rounded, text: error!, action: s.t('retry'), onAction: load)
      else if (products == null)
        const Padding(padding: EdgeInsets.all(40), child: Center(child: CircularProgressIndicator(color: K.azure)))
      else
        GridView.builder(
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          padding: EdgeInsets.zero,
          itemCount: products!.length,
          gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(crossAxisCount: cols, mainAxisSpacing: 14, crossAxisSpacing: 12, mainAxisExtent: 232),
          itemBuilder: (_, i) => ProductCard(product: products![i]),
        ),
    ]);
  }
}

class _Seg extends StatelessWidget {
  const _Seg({required this.icon, required this.label, required this.on, required this.onTap});
  final IconData icon;
  final String label;
  final bool on;
  final VoidCallback onTap;
  @override
  Widget build(BuildContext context) => Expanded(
        child: GestureDetector(
          onTap: onTap,
          child: Container(
            height: 42,
            decoration: BoxDecoration(
              color: on ? Colors.white : null,
              borderRadius: BorderRadius.circular(14),
              boxShadow: on ? [BoxShadow(color: K.azure.withValues(alpha: .14), blurRadius: 12, offset: const Offset(0, 4))] : null,
            ),
            child: Row(mainAxisAlignment: MainAxisAlignment.center, children: [
              Icon(icon, size: 18, color: on ? K.azure : K.tabOff),
              const SizedBox(width: 6),
              Text(label, style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: on ? K.gulf : K.muted2)),
            ]),
          ),
        ),
      );
}

class _Chip extends StatelessWidget {
  const _Chip({required this.label, required this.on, required this.onTap});
  final String label;
  final bool on;
  final VoidCallback onTap;
  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsetsDirectional.only(end: 8),
        child: GestureDetector(
          onTap: onTap,
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 14),
            alignment: Alignment.center,
            decoration: BoxDecoration(
              color: on ? K.azure.withValues(alpha: .16) : Colors.white.withValues(alpha: .55),
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: Colors.white.withValues(alpha: .8)),
            ),
            child: Text(label, style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: on ? K.gulf : K.muted2)),
          ),
        ),
      );
}
