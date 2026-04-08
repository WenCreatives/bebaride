import * as Notifications from 'expo-notifications';
import * as Device from 'expo-device';
import { Platform } from 'react-native';
import { API_BASE } from './api';
import axios from 'axios';

// ─── Configure notification behaviour ──────────────────────────────────────
Notifications.setNotificationHandler({
  handleNotification: async () => ({
    shouldShowAlert: true,
    shouldPlaySound: true,
    shouldSetBadge: true,
  }),
});

// Android notification channel (loud + vibrate)
if (Platform.OS === 'android') {
  Notifications.setNotificationChannelAsync('bebaride-rides', {
    name: 'Ride Alerts',
    importance: Notifications.AndroidImportance.MAX,
    vibrationPattern: [0, 250, 250, 250],
    sound: 'default',
    lightColor: '#27AE60',
  });
}

/**
 * Register for push notifications and return the Expo push token.
 * Only works on physical devices.
 */
export async function registerForPushNotifications() {
  if (!Device.isDevice) {
    console.log('Push notifications require a physical device.');
    return null;
  }

  // Check existing permission
  const { status: existingStatus } = await Notifications.getPermissionsAsync();
  let finalStatus = existingStatus;

  // Request if not granted
  if (existingStatus !== 'granted') {
    const { status } = await Notifications.requestPermissionsAsync();
    finalStatus = status;
  }

  if (finalStatus !== 'granted') {
    console.log('Push notification permission denied.');
    return null;
  }

  // Get Expo push token
  const tokenData = await Notifications.getExpoPushTokenAsync({
    projectId: undefined, // uses app.json slug automatically in Expo Go
  });

  return tokenData.data; // "ExponentPushToken[xxxx]"
}

/**
 * Send the push token to the backend for storage.
 */
export async function sendPushTokenToServer(authToken, pushToken, userType = 'driver') {
  if (!pushToken) return;
  try {
    await axios.post(`${API_BASE}/push/register_token.php`, {
      token: authToken,
      push_token: pushToken,
      user_type: userType,
    });
  } catch (e) {
    console.log('Failed to register push token:', e.message);
  }
}

/**
 * Set up notification listeners.
 * Returns a cleanup function.
 *
 * @param {function} onNotificationReceived  - called when notification shows while app is foregrounded
 * @param {function} onNotificationResponse  - called when user taps a notification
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
