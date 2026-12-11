import 'dart:async';

import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';

import '../state.dart';
import '../ui.dart';
import 'mosques.dart';

Widget categoryIcon(String? name, {double size = 38}) => switch (name) {
      'gallon' => ProductArt(shape: 'gallon', height: size, flat: true),
      'bottle' => ProductArt(shape: 'bottle', height: size, flat: true),
      'carton' => ProductArt(shape: 'carton', height: size * .8, flat: true),
      'tag' => Icon(Icons.local_offer_rounded, size: size, color: K.azure),
      _ => Icon(Icons.water_drop_rounded, size: size, color: K.azure),
    };

List<Map<String, dynamic>> _maps(dynamic value) {
  if (value is! List) return [];
  return [for (final item in value) if (item is Map) Map<String, dynamic>.from(item)];
}

String _saveLabel(AppState s, dynamic percent) => s.t('save_percent').replaceAll(':percent', '$percent');

Future<void> _openExternal(BuildContext context, String url) async {
  final uri = Uri.tryParse(url);
  if (uri == null) return;
  final opened = await launchUrl(uri, mode: LaunchMode.externalApplication);
  if (!opened && context.mounted) toast(context, url);
}

class HomeTab extends StatelessWidget {
  const HomeTab({super.key, required this.onShop, this.onCoupons});
  final VoidCallback onShop;
  final VoidCallback? onCoupons;

  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    return Loader<Map<String, dynamic>>(
      key: ValueKey('home-${s.lang}-${s.loggedIn}'),
      load: () async {
        final data = await s.api.get('/home');
        s.setUnread((data['unread_notifications'] as num?)?.toInt() ?? 0);
        return data;
      },
      builder: (context, data, reload) {
        final banners = _maps(data['banners']);
        final featured = _maps(data['featured']);
        final cats = _maps(data['categories']).where((c) => c['slug'] != 'offers').toList();
        final offers = _maps(data['offers']);
        final packages = _maps(data['packages']);
        final orders = _maps(data['recent_orders']);
        final contact = data['contact'] is Map
            ? Map<String, dynamic>.from(data['contact'] as Map)
            : {
                'phone': s.config['support_phone'] ?? '',
                'whatsapp': s.config['whatsapp'] ?? '',
                'email': s.config['support_email'] ?? '',
              };
        final user = s.user;
        return Screen(onRefresh: reload, showBell: true, children: [
          _BannerCarousel(banners: banners, onShop: onShop),
          if (s.loggedIn && user != null)
            Row(children: [
              Expanded(child: _MiniStat(icon: Icons.account_balance_wallet_rounded, label: s.t('wallet_balance'), value: '${money(user['wallet_balance'])} ${s.t('kwd')}', onTap: () => Navigator.of(context).pushNamed('/wallet'))),
              const SizedBox(width: 10),
              Expanded(child: _MiniStat(icon: Icons.stars_rounded, label: s.t('points'), value: '${user['points']} ${s.t('pts')}', onTap: () => Navigator.of(context).pushNamed('/points'))),
            ]),
          SectionTitle(s.t('promotions'), action: s.t('see_all'), onAction: () => Navigator.of(context).pushNamed('/offers')),
          if (offers.isEmpty)
            EmptyState(icon: Icons.local_offer_rounded, text: s.t('no_offers'))
          else
            SizedBox(
              height: 168,
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                itemCount: offers.length,
                separatorBuilder: (_, _) => const SizedBox(width: 12),
                itemBuilder: (_, i) => _OfferCard(offer: offers[i]),
              ),
            ),
          if (s.loggedIn) ...[
            SectionTitle(s.t('order_again')),
            if (orders.isEmpty)
              EmptyState(icon: Icons.receipt_long_rounded, text: s.t('no_recent_orders'), action: s.t('browse_shop'), onAction: onShop)
            else
              Column(children: [
                for (final order in orders) ...[
                  _ReorderCard(order: order),
                  const SizedBox(height: 10),
                ],
              ]),
          ],
          if (featured.isNotEmpty) ...[
            SectionTitle(s.t('best_sellers'), action: s.t('see_all'), onAction: onShop),
            SizedBox(
              height: productCardHeight,
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                itemCount: featured.length,
                separatorBuilder: (_, _) => const SizedBox(width: 12),
                itemBuilder: (_, i) => ProductCard(product: featured[i], width: 180),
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
              _Cat(icon: const Icon(Icons.local_offer_rounded, size: 38, color: K.azure), label: s.t('offers'), onTap: () => Navigator.of(context).pushNamed('/offers')),
              _Cat(icon: const Icon(Icons.confirmation_number_rounded, size: 38, color: K.azure), label: s.t('coupons'), onTap: onCoupons ?? onShop),
              for (final c in cats)
                _Cat(icon: categoryIcon(c['icon']), label: '${c['name']}', onTap: () {
                  ShopTab.pendingCategory = c['slug'] as String?;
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
          SectionTitle(s.t('packages'), action: s.t('see_all'), onAction: () => Navigator.of(context).pushNamed('/packages')),
          if (packages.isEmpty)
            EmptyState(icon: Icons.calendar_month_rounded, text: s.t('no_packages'))
          else
            SizedBox(
              height: 132,
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                itemCount: packages.length,
                separatorBuilder: (_, _) => const SizedBox(width: 12),
                itemBuilder: (_, i) {
                  final p = packages[i];
                  return SizedBox(
                    width: 230,
                    child: Glass(
                      onTap: () => Navigator.of(context).pushNamed('/packages'),
                      padding: const EdgeInsets.all(14),
                      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                        Row(children: [
                          Expanded(child: Text('${p['name']}', maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w800, color: K.navy))),
                          if (p['save_percent'] != null)
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                              decoration: BoxDecoration(color: K.navy, borderRadius: BorderRadius.circular(99)),
                              child: Text(_saveLabel(s, p['save_percent']), style: const TextStyle(color: Colors.white, fontSize: 10, fontWeight: FontWeight.w800)),
                            ),
                        ]),
                        const Spacer(),
                        Text('${money(p['price'])} ${s.t('kwd')}', style: const TextStyle(fontWeight: FontWeight.w800, color: K.navy2)),
                        if (p['save_percent'] != null)
                          Text(money(p['compare_total']), style: const TextStyle(fontSize: 11, color: K.muted2, decoration: TextDecoration.lineThrough)),
                      ]),
                    ),
                  );
                },
              ),
            ),
          SectionTitle(s.t('contact_us')),
          _ContactStrip(contact: contact),
        ]);
      },
    );
  }
}

class _BannerCarousel extends StatefulWidget {
  const _BannerCarousel({required this.banners, required this.onShop});
  final List<Map<String, dynamic>> banners;
  final VoidCallback onShop;
  @override
  State<_BannerCarousel> createState() => _BannerCarouselState();
}

class _BannerCarouselState extends State<_BannerCarousel> {
  final controller = PageController();
  Timer? timer;
  int index = 0;

  @override
  void initState() {
    super.initState();
    if (widget.banners.length > 1) {
      timer = Timer.periodic(const Duration(seconds: 5), (_) {
        if (!controller.hasClients || widget.banners.isEmpty) return;
        final next = (index + 1) % widget.banners.length;
        controller.animateToPage(next, duration: const Duration(milliseconds: 450), curve: Curves.easeOut);
      });
    }
  }

  @override
  void dispose() {
    timer?.cancel();
    controller.dispose();
    super.dispose();
  }

  void open(Map<String, dynamic>? banner) {
    final link = banner?['link']?.toString() ?? '';
    final uri = Uri.tryParse(link.startsWith('/') ? 'https://water.nrunited.com$link' : link);
    final category = uri?.queryParameters['category'];
    if (category != null && category.isNotEmpty) ShopTab.pendingCategory = category;
    if (link.contains('mosque')) st(context).setDestination('mosque');
    widget.onShop();
  }

  @override
  Widget build(BuildContext context) {
    if (widget.banners.isEmpty) return _HomeHero(banner: null, onOpen: () => widget.onShop());
    return Column(children: [
      SizedBox(
        height: 196,
        child: PageView.builder(
          controller: controller,
          itemCount: widget.banners.length,
          onPageChanged: (i) => setState(() => index = i),
          itemBuilder: (_, i) => _HomeHero(banner: widget.banners[i], onOpen: () => open(widget.banners[i])),
        ),
      ),
      if (widget.banners.length > 1) ...[
        const SizedBox(height: 8),
        Row(mainAxisAlignment: MainAxisAlignment.center, children: [
          for (var i = 0; i < widget.banners.length; i++)
            GestureDetector(
              onTap: () => controller.animateToPage(i, duration: const Duration(milliseconds: 350), curve: Curves.easeOut),
              child: AnimatedContainer(
                duration: const Duration(milliseconds: 200),
                margin: const EdgeInsets.symmetric(horizontal: 3),
                height: 7,
                width: i == index ? 18 : 7,
                decoration: BoxDecoration(color: i == index ? K.azure : K.mist, borderRadius: BorderRadius.circular(99)),
              ),
            ),
        ]),
      ],
    ]);
  }
}

/// Navy promo hero with the bottle and gallon pack shots, like a premium water brand's home banner.
class _HomeHero extends StatelessWidget {
  const _HomeHero({required this.banner, required this.onOpen});
  final Map<String, dynamic>? banner;
  final VoidCallback onOpen;

  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    final image = banner?['image_url'] as String?;
    return GestureDetector(
      onTap: onOpen,
      child: Container(
        height: 196,
        decoration: BoxDecoration(
          gradient: navyGradient,
          borderRadius: BorderRadius.circular(26),
          boxShadow: [BoxShadow(color: K.navy.withValues(alpha: .22), blurRadius: 30, offset: const Offset(0, 14))],
        ),
        clipBehavior: Clip.antiAlias,
        child: Stack(children: [
          PositionedDirectional(
            end: -6,
            bottom: 8,
            child: image != null && image.isNotEmpty
                ? Image.network(image, height: 140, fit: BoxFit.contain)
                : Row(crossAxisAlignment: CrossAxisAlignment.end, children: [
                    Image.asset('assets/demo/bottle.png', height: 118),
                    Image.asset('assets/demo/gallon.png', height: 150),
                  ]),
          ),
          Padding(
            padding: const EdgeInsetsDirectional.fromSTEB(20, 18, 150, 18),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, mainAxisAlignment: MainAxisAlignment.center, children: [
              Text(banner?['tag'] ?? s.t('hero_tag'), style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFFCFE6F8))),
              const SizedBox(height: 6),
              Text(banner?['title'] ?? s.t('tagline'),
                  maxLines: 3, style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w800, height: 1.3, color: Colors.white)),
              const SizedBox(height: 12),
              Row(children: [
                _HeroButton(label: banner?['button'] ?? s.t('order_now'), onTap: onOpen),
                const SizedBox(width: 8),
                _HeroButton(
                  icon: Icons.mosque_rounded,
                  ghost: true,
                  onTap: () {
                    s.setDestination('mosque');
                    onOpen();
                  },
                ),
              ]),
            ]),
          ),
        ]),
      ),
    );
  }
}

class _OfferCard extends StatelessWidget {
  const _OfferCard({required this.offer, this.wide = false});
  final Map<String, dynamic> offer;
  final bool wide;

  Future<void> add(BuildContext context) async {
    final s = st(context);
    var added = 0;
    for (final item in _maps(offer['items'])) {
      final product = item['product'];
      if (product is! Map) continue;
      final p = Map<String, dynamic>.from(product);
      final id = p['id'];
      if (id is! int) continue;
      final qty = (item['qty'] as num?)?.toInt() ?? 1;
      s.setQty(p, s.qty(id) + qty);
      added += qty;
    }
    if (!context.mounted) return;
    toast(context, added > 0 ? s.t('bundle_added') : s.t('reorder_unavailable'), error: added == 0);
  }

  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    final card = Glass(
      padding: const EdgeInsets.all(14),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, mainAxisSize: wide ? MainAxisSize.min : MainAxisSize.max, children: [
        Text('${offer['name'] ?? ''}', maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w800, color: K.navy)),
        if ('${offer['description'] ?? ''}'.isNotEmpty)
          Text('${offer['description']}', maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12, color: K.muted)),
        if (!wide) const Spacer() else const SizedBox(height: 10),
        Row(children: [
          Expanded(child: Text('${money(offer['price'])} ${s.t('kwd')}', style: const TextStyle(fontWeight: FontWeight.w800, color: K.navy2))),
          BlueButton(label: s.t('add_bundle'), small: true, onPressed: () => add(context)),
        ]),
      ]),
    );
    return wide ? card : SizedBox(width: 240, child: card);
  }
}

class OffersScreen extends StatelessWidget {
  const OffersScreen({super.key});
  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    return Loader<Map<String, dynamic>>(
      load: () => s.api.get('/home'),
      builder: (context, data, reload) {
        final offers = _maps(data['offers']);
        return Screen(title: s.t('offers'), onRefresh: reload, children: [
          if (offers.isEmpty)
            EmptyState(icon: Icons.local_offer_rounded, text: s.t('no_offers'))
          else
            for (final offer in offers) _OfferCard(offer: offer, wide: true),
        ]);
      },
    );
  }
}

class _ReorderCard extends StatelessWidget {
  const _ReorderCard({required this.order});
  final Map<String, dynamic> order;

  Future<void> reorder(BuildContext context) async {
    final s = st(context);
    try {
      final r = await s.api.post('/orders/${order['number']}/reorder');
      for (final item in _maps(r['items'])) {
        final product = item['product'];
        if (product is! Map) continue;
        final p = Map<String, dynamic>.from(product);
        final id = p['id'];
        if (id is! int) continue;
        s.setQty(p, s.qty(id) + ((item['qty'] as num?)?.toInt() ?? 1));
      }
      if (context.mounted) toast(context, s.t('reordered'));
    } catch (e) {
      if (context.mounted) toast(context, '$e', error: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    return Glass(
      child: Row(children: [
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text('#${order['number']}', style: const TextStyle(fontWeight: FontWeight.w800, color: K.navy)),
            if ('${order['summary'] ?? ''}'.isNotEmpty)
              Text('${order['summary']}', maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12, color: K.muted)),
            Text('${money(order['total'])} ${s.t('kwd')}', style: const TextStyle(fontWeight: FontWeight.w800, color: K.gulf, fontSize: 13)),
          ]),
        ),
        if (order['can_reorder'] == true) ...[
          const SizedBox(width: 8),
          BlueButton(label: s.t('reorder'), small: true, onPressed: () => reorder(context)),
        ],
      ]),
    );
  }
}

class _MiniStat extends StatelessWidget {
  const _MiniStat({required this.icon, required this.label, required this.value, required this.onTap});
  final IconData icon;
  final String label;
  final String value;
  final VoidCallback onTap;
  @override
  Widget build(BuildContext context) => Glass(
        onTap: onTap,
        padding: const EdgeInsets.all(12),
        child: Row(children: [
          Icon(icon, color: K.azure),
          const SizedBox(width: 8),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(label, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 11, color: K.muted)),
              Text(value, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w800, color: K.gulf)),
            ]),
          ),
        ]),
      );
}

class _ContactStrip extends StatelessWidget {
  const _ContactStrip({required this.contact});
  final Map<String, dynamic> contact;

  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    final phone = '${contact['phone'] ?? ''}'.trim();
    final email = '${contact['email'] ?? ''}'.trim();
    final wa = '${contact['whatsapp'] ?? ''}'.replaceAll(RegExp(r'\D'), '');
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Wrap(spacing: 8, runSpacing: 8, children: [
        if (phone.isNotEmpty) _ContactChip(icon: Icons.phone_rounded, label: s.t('call'), onTap: () => _openExternal(context, 'tel:$phone')),
        if (wa.isNotEmpty) _ContactChip(icon: Icons.chat_rounded, label: s.t('whatsapp'), onTap: () => _openExternal(context, 'https://wa.me/$wa')),
        if (email.isNotEmpty) _ContactChip(icon: Icons.email_rounded, label: s.t('email'), onTap: () => _openExternal(context, 'mailto:$email')),
        _ContactChip(icon: Icons.article_outlined, label: s.t('terms'), onTap: () => Navigator.of(context).pushNamed('/terms')),
      ]),
      if (phone.isEmpty && wa.isEmpty && email.isEmpty) ...[
        const SizedBox(height: 8),
        Text(s.t('contact_empty'), style: const TextStyle(color: K.muted, fontSize: 12)),
      ],
    ]);
  }
}

class _ContactChip extends StatelessWidget {
  const _ContactChip({required this.icon, required this.label, required this.onTap});
  final IconData icon;
  final String label;
  final VoidCallback onTap;
  @override
  Widget build(BuildContext context) => GestureDetector(
        onTap: onTap,
        child: Glass(
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
          radius: 16,
          child: Row(mainAxisSize: MainAxisSize.min, children: [
            Icon(icon, size: 16, color: K.azure),
            const SizedBox(width: 6),
            Text(label, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13, color: K.gulf)),
          ]),
        ),
      );
}

class _HeroButton extends StatelessWidget {
  const _HeroButton({this.label, this.icon, this.ghost = false, required this.onTap});
  final String? label;
  final IconData? icon;
  final bool ghost;
  final VoidCallback onTap;
  @override
  Widget build(BuildContext context) => GestureDetector(
        onTap: onTap,
        child: Container(
          height: 36,
          padding: EdgeInsets.symmetric(horizontal: label != null ? 16 : 10),
          decoration: BoxDecoration(
            color: ghost ? Colors.white.withValues(alpha: .14) : Colors.white,
            borderRadius: BorderRadius.circular(999),
            border: ghost ? Border.all(color: Colors.white.withValues(alpha: .35)) : null,
          ),
          alignment: Alignment.center,
          child: label != null
              ? Text(label!, style: const TextStyle(color: K.navy, fontWeight: FontWeight.w800, fontSize: 12))
              : Icon(icon, color: Colors.white, size: 18),
        ),
      );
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
        const Padding(padding: EdgeInsets.all(40), child: Center(child: LoadingMark()))
      else
        GridView.builder(
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          padding: EdgeInsets.zero,
          itemCount: products!.length,
          gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(crossAxisCount: cols, mainAxisSpacing: 12, crossAxisSpacing: 12, mainAxisExtent: productCardHeight),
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
              color: on ? K.azure.withValues(alpha: .16) : Colors.white,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: K.border),
            ),
            child: Text(label, style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: on ? K.gulf : K.muted2)),
          ),
        ),
      );
}
