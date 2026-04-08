import React, { useState, useRef, useEffect } from 'react';
import {
  View, Text, StyleSheet, TextInput, TouchableOpacity,
  StatusBar, ActivityIndicator, Animated, Alert,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { COLORS, SIZES, SHADOWS } from '../constants/theme';
import { verifyOTP, requestOTP, savePassengerSession } from '../services/api';

const DIGIT_COUNT = 6;
const RESEND_COOLDOWN = 60;

export default function OTPVerifyScreen({ route, navigation }) {
  const { phone, devCode } = route.params;
  const [digits, setDigits]       = useState(Array(DIGIT_COUNT).fill(''));
  const [loading, setLoading]     = useState(false);
  const [resending, setResending] = useState(false);
  const [countdown, setCountdown] = useState(RESEND_COOLDOWN);
  const [shownCode, setShownCode] = useState(devCode || null);
  const inputs = useRef([]);
  const shakeAnim = useRef(new Animated.Value(0)).current;
  const timerRef  = useRef(null);

  useEffect(() => {
    startCountdown();
    // Auto-focus first input
    setTimeout(() => inputs.current[0]?.focus(), 350);
    return () => clearInterval(timerRef.current);
  }, []);

  const startCountdown = () => {
    setCountdown(RESEND_COOLDOWN);
    timerRef.current = setInterval(() => {
      setCountdown((c) => { if (c <= 1) { clearInterval(timerRef.current); return 0; } return c - 1; });
    }, 1000);
  };

  const shake = () => {
    Animated.sequence([
      Animated.timing(shakeAnim, { toValue: 10,  duration: 55, useNativeDriver: true }),
      Animated.timing(shakeAnim, { toValue: -10, duration: 55, useNativeDriver: true }),
      Animated.timing(shakeAnim, { toValue: 6,   duration: 55, useNativeDriver: true }),
      Animated.timing(shakeAnim, { toValue: 0,   duration: 55, useNativeDriver: true }),
    ]).start();
  };

  const handleChange = (text, idx) => {
    const digit = text.replace(/\D/g, '').slice(-1);
    const next = [...digits];
    next[idx] = digit;
    setDigits(next);
    if (digit && idx < DIGIT_COUNT - 1) {
      inputs.current[idx + 1]?.focus();
    }
    // Auto-submit when all 6 filled
    if (digit && idx === DIGIT_COUNT - 1) {
      const full = [...next].join('');
      if (full.length === DIGIT_COUNT) handleVerify(full);
    }
  };

  const handleKeyPress = (e, idx) => {
    if (e.nativeEvent.key === 'Backspace' && !digits[idx] && idx > 0) {
      inputs.current[idx - 1]?.focus();
      const next = [...digits];
      next[idx - 1] = '';
      setDigits(next);
    }
  };

  const handleVerify = async (codeOverride) => {
    const code = codeOverride || digits.join('');
    if (code.length < DIGIT_COUNT) {
      shake();
      Alert.alert('Incomplete', 'Please enter all 6 digits.');
      return;
    }
    setLoading(true);
    try {
      const data = await verifyOTP(phone, code);
      if (data.success) {
        await savePassengerSession({ ...data.passenger, token: data.token });
        if (data.is_new_user) {
          navigation.replace('ProfileSetup', { passenger: data.passenger, token: data.token });
        } else {
          navigation.reset({ index: 0, routes: [{ name: 'Home', params: { passenger: data.passenger } }] });
        }
      } else {
        shake();
        setDigits(Array(DIGIT_COUNT).fill(''));
        inputs.current[0]?.focus();
        Alert.alert('Incorrect Code', data.error || 'The code you entered is wrong.');
      }
    } catch (e) {
      shake();
      Alert.alert('Error', 'Could not verify. Check your connection.');
    } finally {
      setLoading(false);
    }
  };

  const handleResend = async () => {
    if (countdown > 0 || resending) return;
    setResending(true);
    try {
      const data = await requestOTP(phone);
      if (data.success) {
        setShownCode(data.dev_code || null);
        setDigits(Array(DIGIT_COUNT).fill(''));
        inputs.current[0]?.focus();
        startCountdown();
        Alert.alert('Sent!', `A new code was sent to ${phone}.`);
      } else {
        Alert.alert('Error', data.error || 'Could not resend OTP.');
      }
    } catch {
      Alert.alert('Error', 'Connection failed. Try again.');
    } finally {
      setResending(false);
    }
  };

  const maskedPhone = phone.replace(/(\+254)(\d{3})(\d{3})(\d{3})/, '$1 $2 *** $4');

  return (
    <View style={styles.container}>
      <StatusBar barStyle="light-content" />

      {/* Back */}
      <TouchableOpacity style={styles.backBtn} onPress={() => navigation.goBack()}>
        <Ionicons name="arrow-back" size={22} color={COLORS.textPrimary} />
      </TouchableOpacity>

      <View style={styles.content}>
        <Ionicons name="chatbubble-ellipses" size={48} color={COLORS.primary} style={{ marginBottom: 16 }} />
        <Text style={styles.title}>Verify your number</Text>
        <Text style={styles.subtitle}>
          Enter the 6-digit code sent to{'\n'}
          <Text style={styles.phoneHighlight}>{maskedPhone}</Text>
        </Text>

        {/* Sandbox hint */}
        {shownCode && (
          <View style={styles.devBadge}>
            <Ionicons name="flask" size={14} color={COLORS.warning} />
            <Text style={styles.devText}>Sandbox mode: code is <Text style={{ fontWeight: '900' }}>{shownCode}</Text></Text>
          </View>
        )}

        {/* 6-box OTP input */}
        <Animated.View style={[styles.otpRow, { transform: [{ translateX: shakeAnim }] }]}>
          {digits.map((d, i) => (
            <TextInput
              key={i}
              ref={(r) => (inputs.current[i] = r)}
              style={[styles.digitBox, d && styles.digitBoxFilled]}
              value={d}
              onChangeText={(t) => handleChange(t, i)}
              onKeyPress={(e) => handleKeyPress(e, i)}
              keyboardType="number-pad"
              maxLength={1}
              selectTextOnFocus
            />
          ))}
        </Animated.View>

        {/* Verify Button */}
        <TouchableOpacity
          style={[styles.verifyBtn, (loading || digits.join('').length < 6) && styles.verifyBtnDisabled]}
          onPress={() => handleVerify()}
          disabled={loading || digits.join('').length < 6}
        >
          {loading ? <ActivityIndicator color="#fff" /> : <Text style={styles.verifyBtnText}>Verify</Text>}
        </TouchableOpacity>

        {/* Resend */}
        <TouchableOpacity
          style={[styles.resendBtn, countdown > 0 && { opacity: 0.4 }]}
          onPress={handleResend}
          disabled={countdown > 0 || resending}
        >
          {resending ? (
            <ActivityIndicator size="small" color={COLORS.primary} />
          ) : (
            <Text style={styles.resendText}>
              {countdown > 0 ? `Resend code in ${countdown}s` : 'Resend Code'}
            </Text>
          )}
        </TouchableOpacity>
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },
  backBtn: {
    position: 'absolute', top: 54, left: SIZES.padding, zIndex: 10,
    width: 40, height: 40, borderRadius: 12, backgroundColor: COLORS.surface,
    alignItems: 'center', justifyContent: 'center', borderWidth: 1, borderColor: COLORS.border,
  },
  content: {
    flex: 1, paddingHorizontal: SIZES.padding, alignItems: 'center',
    justifyContent: 'center', paddingBottom: 40,
  },
  title: { fontSize: SIZES.xxl, fontWeight: '800', color: COLORS.textPrimary, textAlign: 'center', marginBottom: 10 },
  subtitle: { fontSize: SIZES.md, color: COLORS.textMuted, textAlign: 'center', lineHeight: 22, marginBottom: 24 },
  phoneHighlight: { color: COLORS.textPrimary, fontWeight: '700' },

  devBadge: {
    flexDirection: 'row', alignItems: 'center', gap: 6,
    backgroundColor: 'rgba(243,156,18,0.1)', borderRadius: 8,
    paddingHorizontal: 12, paddingVertical: 8, marginBottom: 24,
    borderWidth: 1, borderColor: 'rgba(243,156,18,0.2)',
  },
  devText: { fontSize: SIZES.sm, color: COLORS.warning },

  otpRow: { flexDirection: 'row', gap: 10, marginBottom: 28, justifyContent: 'center' },
  digitBox: {
    width: 48, height: 58, borderRadius: 12, borderWidth: 2, borderColor: COLORS.border,
    backgroundColor: COLORS.surfaceElevated, fontSize: SIZES.xl, fontWeight: '800',
    color: COLORS.textPrimary, textAlign: 'center',
  },
  digitBoxFilled: { borderColor: COLORS.primary, backgroundColor: 'rgba(21,112,239,0.08)' },

  verifyBtn: {
    backgroundColor: COLORS.primary, borderRadius: SIZES.radiusFull,
    paddingVertical: 15, width: '100%', alignItems: 'center', ...SHADOWS.medium, marginBottom: 16,
  },
  verifyBtnDisabled: { opacity: 0.45 },
  verifyBtnText: { color: '#fff', fontWeight: '800', fontSize: SIZES.base },

  resendBtn: { paddingVertical: 8 },
  resendText: { fontSize: SIZES.md, color: COLORS.primary, fontWeight: '600' },
});
