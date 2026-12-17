import '../bloc/base_cubit.dart';

class NavigationState {
  final int currentTab;
  final int unreadNotifications;

  const NavigationState({
    this.currentTab = 0,
    this.unreadNotifications = 0,
  });

  NavigationState copyWith({
    int? currentTab,
    int? unreadNotifications,
  }) {
    return NavigationState(
      currentTab: currentTab ?? this.currentTab,
      unreadNotifications: unreadNotifications ?? this.unreadNotifications,
    );
  }
}

class NavigationCubit extends BaseCubit<NavigationState> {
  NavigationCubit() : super(const NavigationState());

  void setTab(int index) {
    if (index == state.currentTab) return;
    emit(state.copyWith(currentTab: index));
  }

  void setUnreadNotifications(int count) {
    if (count == state.unreadNotifications) return;
    emit(state.copyWith(unreadNotifications: count));
  }
}
