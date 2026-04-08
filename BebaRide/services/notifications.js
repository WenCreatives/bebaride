import * as Notifications from 'expo-notifications';
import * as Device from 'expo-device';
import { Platform } from 'react-native';
import { API_BASE_URL } from './api';
import axios from 'axios';

// ─── Configure notification behaviour ──────────────────────────────────────
Notifications.setNotificationHandler({
  handleNotification: async () => ({
    shouldShowAlert: true,
    shouldPlaySound: true,
    shouldSetBadge: true,
  }),
});

// Android notification channel
if (Platform.OS === 'android') {
  Notifications.setNotificationChannelAsync('bebaride-rides', {
    name: 'Ride Updates',
    importance: Notifications.AndroidImportance.MAX,
    vibrationPattern: [0, 250, 250, 250],
    sound: 'default',
    lightColor: '#1570EF',
  });
}

/**
 * Register for push notifications and return the Expo push token.
 */
export async function registerForPushNotifications() {
  if (!Device.isDevice) {
    console.log('Push notifications require a physical device.');
    return null;
  }

  const { status: existingStatus } = await Notifications.getPermissionsAsync();
  let finalStatus = existingStatus;

  if (existingStatus !== 'granted') {
    const { status } = await Notifications.requestPermissionsAsync();
    finalStatus = status;
  }

  if (finalStatus !== 'granted') {
    console.log('Push notification permission denied.');
    return null;
  }

  const tokenData = await Notifications.getExpoPushTokenAsync({
    projectId: undefined,
  });

  return tokenData.data;
}

/**
 * Send the push token to the backend.
 */
export async function sendPushTokenToServer(authToken, pushToken) {
  if (!pushToken) return;
  try {
    await axios.post(`${API_BASE_URL}/push/register_token.php`, {
      token: authToken,
      push_token: pushToken,
      user_type: 'passenger',
    });
  } catch (e) {
    console.log('Failed to register push token:', e.message);
  }
}

/**
 * Set up notification listeners.
 */
export function setupNotificationListeners(onNotificationReceived, onNotificationResponse) {
  const receivedSub = Notifications.addNotificationReceivedListener((notification) => {
    const data = notification.request.content.data;
    if (onNotificationReceived) onNotificationReceived(data, notification);
  });

  const responseSub = Notifications.addNotificationResponseReceivedListener((response) => {
    const data = response.notification.request.content.data;
    if (onNotificationResponse) onNotificationResponse(data, response);
  });

  return () => {
    receivedSub.remove();
    responseSub.remove();
  };
}
