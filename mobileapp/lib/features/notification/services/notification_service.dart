import '../../../core/network/api_client.dart';
import '../models/notification_models.dart';

class NotificationService {
  final ApiClient api;
  const NotificationService(this.api);

  Future<NotificationListResponse> fetchNotifications({String category = 'all'}) async {
    final res = await api.get('/doctor/notifications', query: {
      if (category.isNotEmpty && category != 'all') 'category': category,
    });
    return NotificationListResponse.fromJson(res);
  }

  Future<void> markAllRead() async {
    await api.patch('/doctor/notifications/read-all');
  }

  Future<void> markRead(int id) async {
    await api.patch('/doctor/notifications/$id/read');
  }
}
