import React, { useEffect, useState } from 'react';
import { NavigationContainer, DefaultTheme } from '@react-navigation/native';
import { createStackNavigator } from '@react-navigation/stack';
import { StatusBar } from 'expo-status-bar';
import { ActivityIndicator, View } from 'react-native';
import {
  useFonts, Inter_400Regular, Inter_500Medium,
  Inter_600SemiBold, Inter_700Bold, Inter_800ExtraBold,
} from '@expo-google-fonts/inter';
import * as SplashScreen from 'expo-splash-screen';

import HomeScreen          from './screens/HomeScreen';
import LocationSearchScreen from './screens/LocationSearchScreen';
import RideSelectionScreen from './screens/RideSelectionScreen';
import BookingScreen       from './screens/BookingScreen';
import ConfirmationScreen  from './screens/ConfirmationScreen';
import PhoneAuthScreen     from './screens/PhoneAuthScreen';
import OTPVerifyScreen     from './screens/OTPVerifyScreen';
import ProfileSetupScreen  from './screens/ProfileSetupScreen';
import RideHistoryScreen   from './screens/RideHistoryScreen';
import PaymentScreen       from './screens/PaymentScreen';
import RatingScreen        from './screens/RatingScreen';
import ChatScreen          from './screens/ChatScreen';

import { getPassengerSession } from './services/api';
import { COLORS } from './constants/theme';
import {
  registerForPushNotifications,
  sendPushTokenToServer,
  setupNotificationListeners,
} from './services/notifications';

SplashScreen.preventAutoHideAsync();

const Stack = createStackNavigator();

const BebaRideTheme = {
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

const slideInterpolator = ({ current, next, layouts }) => ({
  cardStyle: {
    transform: [{
      translateX: current.progress.interpolate({
        inputRange: [0, 1],
        outputRange: [layouts.screen.width, 0],
      }),
    }],
    opacity: next ? next.progress.interpolate({ inputRange: [0, 1], outputRange: [1, 0.85] }) : 1,
  },
});

export default function App() {
  const [initialRoute, setInitialRoute]   = useState(null);
  const [initialParams, setInitialParams] = useState({});

  const [fontsLoaded] = useFonts({
    Inter_400Regular, Inter_500Medium, Inter_600SemiBold,
    Inter_700Bold, Inter_800ExtraBold,
  });

  useEffect(() => {
    (async () => {
      try {
        const session = await getPassengerSession();
        if (session?.token) {
          setInitialRoute('Home');
          setInitialParams({ passenger: session });

          // Register push token for ride updates
          const pushToken = await registerForPushNotifications();
          if (pushToken) {
            await sendPushTokenToServer(session.token, pushToken);
          }
        } else {
          setInitialRoute('PhoneAuth');
        }
      } catch {
        setInitialRoute('PhoneAuth');
      } finally {
        if (fontsLoaded) SplashScreen.hideAsync();
      }
    })();

    // Notification listeners
    const cleanup = setupNotificationListeners(
      (data) => console.log('Notification received:', data),
      (data) => console.log('Notification tapped:', data)
    );
    return cleanup;
  }, [fontsLoaded]);

  if (!fontsLoaded || !initialRoute) {
    return (
      <View style={{ flex: 1, backgroundColor: COLORS.background, alignItems: 'center', justifyContent: 'center' }}>
        <ActivityIndicator color={COLORS.primary} size="large" />
      </View>
    );
  }

  return (
    <NavigationContainer theme={BebaRideTheme}>
      <StatusBar style="light" />
      <Stack.Navigator
        initialRouteName={initialRoute}
        screenOptions={{
          headerShown: false,
          cardStyle: { backgroundColor: COLORS.background },
          gestureEnabled: true,
          cardStyleInterpolator: slideInterpolator,
        }}
      >
        {/* Auth */}
        <Stack.Screen name="PhoneAuth"    component={PhoneAuthScreen} />
        <Stack.Screen name="OTPVerify"    component={OTPVerifyScreen} />
        <Stack.Screen name="ProfileSetup" component={ProfileSetupScreen} />

        {/* Main */}
        <Stack.Screen
          name="Home"
          component={HomeScreen}
          initialParams={initialRoute === 'Home' ? initialParams : {}}
        />
        <Stack.Screen name="LocationSearch" component={LocationSearchScreen} />
        <Stack.Screen name="RideSelection"  component={RideSelectionScreen} />
        <Stack.Screen name="Booking"        component={BookingScreen} />
        <Stack.Screen name="Confirmation"   component={ConfirmationScreen} />
        <Stack.Screen name="RideHistory"    component={RideHistoryScreen} />
        <Stack.Screen name="Payment"        component={PaymentScreen} />
        <Stack.Screen name="Rating"         component={RatingScreen} />
        <Stack.Screen name="Chat"           component={ChatScreen} />
      </Stack.Navigator>
    </NavigationContainer>
  );
}
