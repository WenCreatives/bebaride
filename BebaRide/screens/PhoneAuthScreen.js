import React, { useState, useRef } from 'react';
import {
  View, Text, StyleSheet, TextInput, TouchableOpacity,
  StatusBar, ActivityIndicator, Animated, KeyboardAvoidingView,
  Platform, Alert,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { COLORS, SIZES, SHADOWS } from '../constants/theme';
import { requestOTP } from '../services/api';

export default function PhoneAuthScreen({ navigation }) {
  const [phone, setPhone]   = useState('');
  const [loading, setLoading] = useState(false);
  const shakeAnim = useRef(new Animated.Value(0)).current;
  const fadeAnim  = useRef(new Animated.Value(0)).current;

  React.useEffect(() => {
    Animated.timing(fadeAnim, { toValue: 1, duration: 600, useNativeDriver: true }).start();
  }, []);

  const shake = () => {
    Animated.sequence([
      Animated.timing(shakeAnim, { toValue: 10,  duration: 55, useNativeDriver: true }),
      Animated.timing(shakeAnim, { toValue: -10, duration: 55, useNativeDriver: true }),
      Animated.timing(shakeAnim, { toValue: 6,   duration: 55, useNativeDriver: true }),
      Animated.timing(shakeAnim, { toValue: 0,   duration: 55, useNativeDriver: true }),
    ]).start();
  };

  const handleSend = async () => {
    const cleaned = phone.replace(/\s+/g, '').replace(/^0/, '');
    if (cleaned.length !== 9 || !/^\d{9}$/.test(cleaned)) {
      shake();
      Alert.alert('Invalid Number', 'Please enter a valid 9-digit Kenyan phone number.');
      return;
    }
    setLoading(true);
    try {
      const fullPhone = '+254' + cleaned;
      const data = await requestOTP(fullPhone);
      if (data.success) {
        navigation.navigate('OTPVerify', {
          phone: fullPhone,
          devCode: data.dev_code,  // only present in sandbox
        });
      } else {
        shake();
        Alert.alert('Error', data.error || 'Could not send OTP. Please try again.');
      }
    } catch (e) {
      shake();
      Alert.alert('Connection Error', 'Check your internet connection and try again.');
    } finally {
      setLoading(false);
    }
  };

  const displayPhone = phone.replace(/\D/g, '').slice(0, 9);

  return (
    <KeyboardAvoidingView
      style={styles.container}
      behavior={Platform.OS === 'ios' ? 'padding' : undefined}
    >
      <StatusBar barStyle="light-content" />
      <View style={styles.glow} />

      <Animated.View style={[styles.content, { opacity: fadeAnim }]}>
        {/* Logo area */}
        <View style={styles.logoSection}>
          <View style={styles.logoRing}>
            <Ionicons name="car-sport" size={40} color={COLORS.primary} />
          </View>
          <Text style={styles.appName}>Bebaride</Text>
          <Text style={styles.tagline}>Your ride, your way</Text>
        </View>

        {/* Card */}
        <Animated.View style={[styles.card, { transform: [{ translateX: shakeAnim }] }]}>
          <Text style={styles.cardTitle}>Enter your number</Text>
          <Text style={styles.cardSub}>
            We'll send a verification code to your Kenyan number
          </Text>

          {/* Phone input */}
          <View style={styles.phoneRow}>
            <View style={styles.countryCode}>
              <Text style={styles.flag}>🇰🇪</Text>
              <Text style={styles.dialCode}>+254</Text>
            </View>
            <TextInput
              style={styles.phoneInput}
              value={displayPhone}
              onChangeText={(t) => setPhone(t.replace(/\D/g, '').slice(0, 9))}
              placeholder="712 345 678"
              placeholderTextColor={COLORS.textMuted}
              keyboardType="phone-pad"
              maxLength={9}
              autoFocus
            />
          </View>

          <TouchableOpacity
            style={[styles.sendBtn, (!displayPhone || displayPhone.length < 9 || loading) && styles.sendBtnDisabled]}
            onPress={handleSend}
            disabled={loading || displayPhone.length < 9}
          >
            {loading ? (
              <ActivityIndicator color="#fff" />
            ) : (
              <>
                <Text style={styles.sendBtnText}>Send OTP</Text>
                <Ionicons name="arrow-forward" size={18} color="#fff" />
              </>
            )}
          </TouchableOpacity>
        </Animated.View>

        <Text style={styles.terms}>
          By continuing, you agree to Bebaride's Terms of Service and Privacy Policy.
        </Text>
      </Animated.View>
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },
  glow: {
    position: 'absolute', top: -100, alignSelf: 'center',
    width: 350, height: 350, borderRadius: 175,
    backgroundColor: 'rgba(21,112,239,0.08)',
  },
  content: { flex: 1, paddingHorizontal: SIZES.padding, justifyContent: 'center' },

  logoSection: { alignItems: 'center', marginBottom: 40 },
  logoRing: {
    width: 80, height: 80, borderRadius: 24,
    backgroundColor: COLORS.primaryLight, alignItems: 'center', justifyContent: 'center',
    marginBottom: 14, borderWidth: 1, borderColor: 'rgba(21,112,239,0.25)',
  },
  appName: { fontSize: SIZES.xxxl, fontWeight: '900', color: COLORS.textPrimary, letterSpacing: 1 },
  tagline: { fontSize: SIZES.md, color: COLORS.textMuted, marginTop: 6, fontWeight: '500' },

  card: {
    backgroundColor: COLORS.surface, borderRadius: 20, padding: SIZES.padding,
    borderWidth: 1, borderColor: COLORS.border, ...SHADOWS.large, marginBottom: 24,
  },
  cardTitle: { fontSize: SIZES.xl, fontWeight: '800', color: COLORS.textPrimary, marginBottom: 6 },
  cardSub: { fontSize: SIZES.md, color: COLORS.textMuted, lineHeight: 20, marginBottom: 20 },

  phoneRow: {
    flexDirection: 'row', alignItems: 'center',
    backgroundColor: COLORS.surfaceElevated, borderRadius: SIZES.radius,
    borderWidth: 1, borderColor: COLORS.border, marginBottom: 16, overflow: 'hidden',
  },
  countryCode: {
    flexDirection: 'row', alignItems: 'center', gap: 6,
    paddingHorizontal: 14, paddingVertical: 14,
    borderRightWidth: 1, borderRightColor: COLORS.border,
    backgroundColor: COLORS.surfaceElevated,
  },
  flag: { fontSize: 20 },
  dialCode: { fontSize: SIZES.md, color: COLORS.textPrimary, fontWeight: '600' },
  phoneInput: {
    flex: 1, fontSize: SIZES.lg, color: COLORS.textPrimary,
    paddingHorizontal: 14, paddingVertical: 14, letterSpacing: 2,
  },

  sendBtn: {
    backgroundColor: COLORS.primary, borderRadius: SIZES.radiusFull,
    paddingVertical: 15, flexDirection: 'row', alignItems: 'center',
    justifyContent: 'center', gap: 10, ...SHADOWS.medium,
  },
  sendBtnDisabled: { opacity: 0.45 },
  sendBtnText: { color: '#fff', fontWeight: '800', fontSize: SIZES.base },

  terms: { fontSize: SIZES.sm, color: COLORS.textMuted, textAlign: 'center', lineHeight: 18 },
});
