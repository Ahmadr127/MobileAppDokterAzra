import 'package:flutter/material.dart';
import '../theme/azra_theme.dart';

class AzraShimmer extends StatefulWidget {
  final Widget child;
  const AzraShimmer({super.key, required this.child});

  @override
  State<AzraShimmer> createState() => _AzraShimmerState();
}

class _AzraShimmerState extends State<AzraShimmer> with SingleTickerProviderStateMixin {
  late final AnimationController _controller;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1150),
    )..repeat(reverse: true);
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _controller,
      builder: (_, child) => Opacity(
        opacity: 0.48 + (_controller.value * 0.44),
        child: child,
      ),
      child: widget.child,
    );
  }
}

class AzraSkeletonBox extends StatelessWidget {
  final double? width;
  final double height;
  final double radius;

  const AzraSkeletonBox({
    super.key,
    this.width,
    required this.height,
    this.radius = 8,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      width: width,
      height: height,
      decoration: BoxDecoration(
        color: const Color(0xFFE2E8F0),
        borderRadius: BorderRadius.circular(radius),
      ),
    );
  }
}

class AzraListSkeleton extends StatelessWidget {
  final int itemCount;
  final EdgeInsetsGeometry padding;

  const AzraListSkeleton({
    super.key,
    this.itemCount = 4,
    this.padding = const EdgeInsets.all(16),
  });

  @override
  Widget build(BuildContext context) {
    return AzraShimmer(
      child: ListView.separated(
        physics: const NeverScrollableScrollPhysics(),
        padding: padding,
        itemCount: itemCount,
        separatorBuilder: (_, _) => const SizedBox(height: 12),
        itemBuilder: (_, _) => Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: const Color(0xFFE2E8F0)),
          ),
          child: const Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  AzraSkeletonBox(width: 150, height: 14),
                  AzraSkeletonBox(width: 78, height: 22, radius: 999),
                ],
              ),
              SizedBox(height: 10),
              AzraSkeletonBox(width: 210, height: 12),
              SizedBox(height: 8),
              AzraSkeletonBox(width: 130, height: 12),
            ],
          ),
        ),
      ),
    );
  }
}

class AzraBerandaSkeleton extends StatelessWidget {
  const AzraBerandaSkeleton({super.key});

  @override
  Widget build(BuildContext context) {
    return AzraShimmer(
      child: ListView(
        physics: const NeverScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(18),
              border: Border.all(color: const Color(0xFFE2E8F0)),
            ),
            child: const Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                AzraSkeletonBox(width: 130, height: 12),
                SizedBox(height: 10),
                AzraSkeletonBox(width: 200, height: 18),
                SizedBox(height: 12),
                Row(
                  children: [
                    Expanded(child: AzraSkeletonBox(height: 44, radius: 12)),
                    SizedBox(width: 10),
                    Expanded(child: AzraSkeletonBox(height: 44, radius: 12)),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          const AzraSkeletonBox(width: 160, height: 14),
          const SizedBox(height: 10),
          ...List.generate(
            3,
            (_) => Container(
              margin: const EdgeInsets.only(bottom: 10),
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: const Color(0xFFE2E8F0)),
              ),
              child: const Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      AzraSkeletonBox(width: 140, height: 14),
                      AzraSkeletonBox(width: 90, height: 22, radius: 999),
                    ],
                  ),
                  SizedBox(height: 10),
                  AzraSkeletonBox(width: 190, height: 12),
                  SizedBox(height: 10),
                  Row(
                    children: [
                      AzraSkeletonBox(width: 110, height: 22, radius: 8),
                      SizedBox(width: 6),
                      AzraSkeletonBox(width: 110, height: 22, radius: 8),
                    ],
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class AzraDashboardSkeleton extends StatelessWidget {
  const AzraDashboardSkeleton({super.key});

  @override
  Widget build(BuildContext context) {
    return AzraShimmer(
      child: ListView(
        physics: const NeverScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.end,
            children: const [
              AzraSkeletonBox(width: 125, height: 28, radius: 8),
            ],
          ),
          const SizedBox(height: 10),
          GridView.count(
            crossAxisCount: 2,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            mainAxisSpacing: 10,
            crossAxisSpacing: 10,
            childAspectRatio: 1.85,
            children: List.generate(
              4,
              (_) => Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: const Color(0xFFE2E8F0)),
                ),
                child: const Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    AzraSkeletonBox(width: 95, height: 10),
                    AzraSkeletonBox(width: 55, height: 22),
                  ],
                ),
              ),
            ),
          ),
          const SizedBox(height: 16),
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: const Color(0xFFE2E8F0)),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const AzraSkeletonBox(width: 170, height: 15),
                const SizedBox(height: 6),
                const AzraSkeletonBox(width: 220, height: 11),
                const SizedBox(height: 14),
                ...List.generate(
                  3,
                  (_) => const Padding(
                    padding: EdgeInsets.only(bottom: 14),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        AzraSkeletonBox(width: 160, height: 13),
                        SizedBox(height: 6),
                        AzraSkeletonBox(width: 240, height: 11),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class AzraFadeIn extends StatelessWidget {
  final Widget child;
  final Duration duration;

  const AzraFadeIn({
    super.key,
    required this.child,
    this.duration = const Duration(milliseconds: 220),
  });

  @override
  Widget build(BuildContext context) {
    return TweenAnimationBuilder<double>(
      tween: Tween(begin: 0, end: 1),
      duration: duration,
      curve: Curves.easeOutCubic,
      builder: (_, value, child) => Opacity(
        opacity: value,
        child: Transform.translate(
          offset: Offset(0, (1 - value) * 6),
          child: child,
        ),
      ),
      child: child,
    );
  }
}

/// Lazy-loads long lists in incremental batches as the user scrolls down,
/// showing a compact bottom spinner when additional items are being revealed.
class AzraLazyListView extends StatefulWidget {
  final int totalCount;
  final int pageSize;
  final EdgeInsetsGeometry padding;
  final IndexedWidgetBuilder itemBuilder;
  final IndexedWidgetBuilder? separatorBuilder;

  const AzraLazyListView({
    super.key,
    required this.totalCount,
    this.pageSize = 15,
    this.padding = const EdgeInsets.all(16),
    required this.itemBuilder,
    this.separatorBuilder,
  });

  @override
  State<AzraLazyListView> createState() => _AzraLazyListViewState();
}

class _AzraLazyListViewState extends State<AzraLazyListView> {
  final ScrollController _scrollController = ScrollController();
  late int _visibleCount;
  bool _loadingMore = false;

  @override
  void initState() {
    super.initState();
    _visibleCount = widget.totalCount < widget.pageSize ? widget.totalCount : widget.pageSize;
    _scrollController.addListener(_onScroll);
  }

  @override
  void didUpdateWidget(covariant AzraLazyListView oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.totalCount != widget.totalCount) {
      _visibleCount = widget.totalCount < widget.pageSize ? widget.totalCount : widget.pageSize;
    }
  }

  void _onScroll() {
    if (_loadingMore || _visibleCount >= widget.totalCount) return;
    if (!_scrollController.hasClients) return;
    final pos = _scrollController.position;
    if (pos.pixels >= pos.maxScrollExtent - 160) {
      setState(() => _loadingMore = true);
      Future.delayed(const Duration(milliseconds: 160), () {
        if (!mounted) return;
        setState(() {
          final next = _visibleCount + widget.pageSize;
          _visibleCount = next > widget.totalCount ? widget.totalCount : next;
          _loadingMore = false;
        });
      });
    }
  }

  @override
  void dispose() {
    _scrollController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final hasMore = _visibleCount < widget.totalCount;
    final itemCount = _visibleCount + (hasMore ? 1 : 0);

    return ListView.separated(
      controller: _scrollController,
      padding: widget.padding,
      itemCount: itemCount,
      separatorBuilder: widget.separatorBuilder ?? (_, _) => const SizedBox(height: 10),
      itemBuilder: (context, idx) {
        if (idx >= _visibleCount) {
          return const Padding(
            padding: EdgeInsets.symmetric(vertical: 12),
            child: Center(
              child: SizedBox(
                width: 22,
                height: 22,
                child: CircularProgressIndicator(strokeWidth: 2.2, color: AzraColors.pine),
              ),
            ),
          );
        }
        return widget.itemBuilder(context, idx);
      },
    );
  }
}
