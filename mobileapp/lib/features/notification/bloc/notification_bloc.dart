import '../../../core/bloc/base_cubit.dart';
import '../models/notification_models.dart';
import '../services/notification_service.dart';

class NotificationState {
  final bool loading;
  final String category;
  final NotificationListResponse? data;
  final String? error;

  const NotificationState({
    this.loading = true,
    this.category = 'all',
    this.data,
    this.error,
  });
}

class NotificationCubit extends BaseCubit<NotificationState> {
  final NotificationService service;

  NotificationCubit(this.service) : super(const NotificationState());

  Future<void> load({String? category}) async {
    final nextCategory = category ?? state.category;
    emit(NotificationState(loading: true, category: nextCategory, data: state.data));
    try {
      final res = await service.fetchNotifications(category: nextCategory);
      emit(NotificationState(loading: false, category: nextCategory, data: res));
    } catch (e) {
      emit(NotificationState(loading: false, category: nextCategory, data: state.data, error: e.toString()));
    }
  }
}
