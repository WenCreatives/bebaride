import React, { useState, useRef } from 'react';
import {
  View, Text, StyleSheet, TextInput, TouchableOpacity,
  StatusBar, ActivityIndicator, Alert, Animated, Image, KeyboardAvoidingView, Platform,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { COLORS, SIZES, SHADOWS } from '../constants/theme';
import { driverLogin, saveSession } from '../services/api';

export default function LoginScreen({ navigation }) {
  const [phone, setPhone]       = useState('');
  const [password, setPassword] = useState('');
  const [showPass, setShowPass] = useState(false);
  const [loading, setLoading]   = useState(false);
  const shakeAnim = useRef(new Animated.Value(0)).current;

  const shake = () => {
    Animated.sequence([
      Animated.timing(shakeAnim, { toValue: 10, duration: 60, useNativeDriver: true }),
      Animated.timing(shakeAnim, { toValue: -10, duration: 60, useNativeDriver: true }),
      Animated.timing(shakeAnim, { toValue: 6, duration: 60, useNativeDriver: true }),
      Animated.timing(shakeAnim, { toValue: 0, duration: 60, useNativeDriver: true }),
    ]).start();
  };

  const handleLogin = async () => {
    if (!phone.trim() || !password.trim()) {
      shake();
      Alert.alert('Required', 'Please enter your phone number and password.');
      return;
    }
    setLoading(true);
    try {
      const data = await driverLogin(phone.trim(), password.trim());
      if (data.success) {
        await saveSession(data);
        navigation.reset({ index: 0, routes: [{ name: 'Home' }] });
      } else {
        shake();
        Alert.alert('Login Failed', data.error || 'Invalid credentials.');
      }
    } catch (e) {
      shake();
      Alert.alert('Connection Error', 'Could not reach the server. Check your data connection.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <KeyboardAvoidingView
      style={styles.container}
      behavior={Platform.OS === 'ios' ? 'padding' : undefined}
    >
      <StatusBar barStyle="light-content" />

      {/* Background glow */}
      <View style={styles.glow} />

      <View style={styles.content}>
        {/* Logo */}
        <View style={styles.logoWrap}>
          <View style={styles.logoIcon}>
            <Ionicons name="car-sport" size={42} color={COLORS.primary} />
          </View>
          <Text style={styles.logoTitle}>Bebaride</Text>
          <Text style={styles.logoSub}>Driver Portal</Text>
        </View>

        {/* Form */}
        <Animated.View style={[styles.form, { transform: [{ translateX: shakeAnim }] }]}>
          <Text style={styles.formTitle}>Sign In</Text>

          {/* Phone */}
          <View style={styles.inputGroup}>
            <Text style={styles.inputLabel}>Phone Number</Text>
            <View style={styles.inputRow}>
              <Ionicons name="call-outline" size={18} color={COLORS.textMuted} style={styles.inputIcon} />
              <TextInput
                style={styles.input}
                value={phone}
                onChangeText={setPhone}
                placeholder="0712 345 678"
                placeholderTextColor={COLORS.textMuted}
                keyboardType="phone-pad"
                autoCapitalize="none"
              />
            </View>
          </View>

          {/* Password */}
          <View style={styles.inputGroup}>
            <Text style={styles.inputLabel}>Password</Text>
            <View style={styles.inputRow}>
              <Ionicons name="lock-closed-outline" size={18} color={COLORS.textMuted} style={styles.inputIcon} />
              <TextInput
                style={[styles.input, { flex: 1 }]}
                value={password}
                onChangeText={setPassword}
                placeholder="Enter your password"
                placeholderTextColor={COLORS.textMuted}
                secureTextEntry={!showPass}
              />
              <TouchableOpacity onPress={() => setShowPass(!showPass)} style={styles.eyeBtn}>
                <Ionicons name={showPass ? 'eye-off-outline' : 'eye-outline'} size={18} color={COLORS.textMuted} />
              </TouchableOpacity>
            </View>
          </View>

          {/* Login Button */}
          <TouchableOpacity
            style={[styles.loginBtn, loading && { opacity: 0.7 }]}
            onPress={handleLogin}
            disabled={loading}
          >
            {loading ? (
              <ActivityIndicator color="#fff" />
            ) : (
              <>
                <Ionicons name="log-in-outline" size={20} color="#fff" />
                <Text style={styles.loginBtnText}>SIGN IN</Text>
              </>
            )}
          </TouchableOpacity>
        </Animated.View>

        <Text style={styles.contactText}>
          Not registered? Contact Bebaride admin to get access.
        </Text>
      </View>
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },
  glow: {
    position: 'absolute', top: -80, alignSelf: 'center',
    width: 320, height: 320, borderRadius: 160,
    backgroundColor: 'rgba(39,174,96,0.08)',
  },
  content: { flex: 1, justifyContent: 'center', paddingHorizontal: SIZES.padding },

  logoWrap: { alignItems: 'center', marginBottom: 40 },
  logoIcon: {
    width: 80, height: 80, borderRadius: 24,
    backgroundColor: COLORS.primaryLight, alignItems: 'center', justifyContent: 'center',
    marginBottom: 14, borderWidth: 1, borderColor: 'rgba(39,174,96,0.25)',
  },
  logoTitle: { fontSize: SIZES.xxxl, fontWeight: '900', color: COLORS.textPrimary, letterSpacing: 1 },
  logoSub:   { fontSize: SIZES.base, color: COLORS.primary, fontWeight: '600', marginTop: 4, letterSpacing: 2, textTransform: 'uppercase' },

  form: {
    backgroundColor: COLORS.surface, borderRadius: 20,
    padding: SIZES.padding, borderWidth: 1, borderColor: COLORS.border, ...SHADOWS.large,
    marginBottom: 24,
  },
  formTitle: { fontSize: SIZES.xl, fontWeight: '700', color: COLORS.textPrimary, marginBottom: 20 },

  inputGroup: { marginBottom: 16 },
  inputLabel: { fontSize: SIZES.sm, color: COLORS.textMuted, marginBottom: 6, fontWeight: '600' },
  inputRow: {
    flexDirection: 'row', alignItems: 'center',
    backgroundColor: COLORS.surfaceElevated, borderRadius: SIZES.radius,
    borderWidth: 1, borderColor: COLORS.border, paddingHorizontal: 12,
  },
  inputIcon: { marginRight: 8 },
  input: { flex: 1, fontSize: SIZES.md, color: COLORS.textPrimary, paddingVertical: 13 },
  eyeBtn: { padding: 6 },

  loginBtn: {
    backgroundColor: COLORS.primary, borderRadius: SIZES.radiusFull,
    paddingVertical: 16, flexDirection: 'row', alignItems: 'center',
    justifyContent: 'center', gap: 10, marginTop: 8, ...SHADOWS.medium,
  },
  loginBtnText: { color: '#fff', fontWeight: '800', fontSize: SIZES.base, letterSpacing: 1 },

  contactText: { fontSize: SIZES.sm, color: COLORS.textMuted, textAlign: 'center', lineHeight: 20 },
});
