import React, { useEffect, useState, useRef } from 'react';
import { NavigationContainer, DefaultTheme } from '@react-navigation/native';
import { createStackNavigator } from '@react-navigation/stack';
import { StatusBar } from 'expo-status-bar';
import { ActivityIndicator, View, Alert } from 'react-native';
import * as SplashScreen from 'expo-splash-screen';

import LoginScreen      from './screens/LoginScreen';
import HomeScreen       from './screens/HomeScreen';
import ActiveRideScreen from './screens/ActiveRideScreen';
import EarningsScreen   from './screens/EarningsScreen';
import ProfileScreen    from './screens/ProfileScreen';
import ChatScreen       from './screens/ChatScreen';

import { getSession } from './services/api';
import { COLORS }     from './constants/theme';
import {
  registerForPushNotifications,
  sendPushTokenToServer,
  setupNotificationListeners,
} from './services/notifications';

SplashScreen.preventAutoHideAsync();

const Stack = createStackNavigator();

const DriverTheme = {
  ...DefaultTheme,
  colors: {
    ...DefaultTheme.colors,
    background:   COLORS.background,
    card:         COLORS.surface,
    border:       COLORS.border,
    text:         COLORS.textPrimary,
    primary:      COLORS.primary,
    notification: COLORS.primary,
  },
};

export default function App() {
  const [initialRoute, setInitialRoute] = useState(null);
  const [initialParams, setInitialParams] = useState({});
  const navigationRef = useRef(null);

  useEffect(() => {
    (async () => {
      try {
        const session = await getSession();
        if (session?.driver_id && session?.token) {
          setInitialRoute('Home');
          setInitialParams({ driver: session });

          // Register push token
          const pushToken = await registerForPushNotifications();
          if (pushToken) {
            await sendPushTokenToServer(session.token, pushToken, 'driver');
          }
        } else {
          setInitialRoute('Login');
        }
      } catch {
        setInitialRoute('Login');
      } finally {
        SplashScreen.hideAsync();
      }
    })();

    // Set up notification tap handler
    const cleanup = setupNotificationListeners(
      // Notification received while app is open
      (data) => {
        console.log('Notification received:', data);
      },
      // User tapped notification
      (data) => {
        if (data?.screen === 'IncomingBooking') {
          // The HomeScreen polling will pick up the new booking automatically
          // but we can give a heads-up
          Alert.alert('New Ride!', 'Check your dashboard for the incoming ride request.');
        }
      }
    );

    return cleanup;
  }, []);

  if (!initialRoute) {
    return (
      <View style={{ flex: 1, backgroundColor: COLORS.background, alignItems: 'center', justifyContent: 'center' }}>
        <ActivityIndicator color={COLORS.primary} size="large" />
      </View>
    );
  }

  return (
    <NavigationContainer ref={navigationRef} theme={DriverTheme}>
      <StatusBar style="light" />
      <Stack.Navigator
        initialRouteName={initialRoute}
        screenOptions={{
          headerShown: false,
          cardStyle: { backgroundColor: COLORS.background },
          gestureEnabled: true,
          cardStyleInterpolator: ({ current, layouts }) => ({
            cardStyle: {
              transform: [{
                translateX: current.progress.interpolate({
                  inputRange: [0, 1],
                  outputRange: [layouts.screen.width, 0],
                }),
              }],
            },
          }),
        }}
      >
        <Stack.Screen name="Login"      component={LoginScreen} />
        <Stack.Screen
          name="Home"
          component={HomeScreen}
          initialParams={initialRoute === 'Home' ? initialParams : {}}
        />
        <Stack.Screen name="ActiveRide" component={ActiveRideScreen} />
        <Stack.Screen name="Earnings"   component={EarningsScreen} />
        <Stack.Screen name="Profile"    component={ProfileScreen} />
        <Stack.Screen name="Chat"       component={ChatScreen} />
      </Stack.Navigator>
    </NavigationContainer>
  );
}
