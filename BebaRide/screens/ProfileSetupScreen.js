import React, { useState, useRef, useEffect } from 'react';
import {
  View, Text, StyleSheet, TextInput, TouchableOpacity,
  StatusBar, ActivityIndicator, Animated, KeyboardAvoidingView, Platform, Alert,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { COLORS, SIZES, SHADOWS } from '../constants/theme';
import { updateProfile, savePassengerSession } from '../services/api';

export default function ProfileSetupScreen({ route, navigation }) {
  const { passenger, token } = route.params;
  const [name, setName]     = useState('');
  const [email, setEmail]   = useState('');
  const [loading, setLoading] = useState(false);
  const fadeAnim  = useRef(new Animated.Value(0)).current;
  const slideAnim = useRef(new Animated.Value(30)).current;

  useEffect(() => {
    Animated.parallel([
      Animated.timing(fadeAnim,  { toValue: 1, duration: 500, useNativeDriver: true }),
      Animated.spring(slideAnim, { toValue: 0, tension: 55, friction: 9, useNativeDriver: true }),
    ]).start();
  }, []);

  const handleContinue = async () => {
    if (!name.trim()) {
      Alert.alert('Required', 'Please enter your name.');
      return;
    }
    setLoading(true);
    try {
      const data = await updateProfile(token, name.trim(), email.trim());
      if (data.success) {
        await savePassengerSession({ ...data.passenger, token });
        navigation.reset({
          index: 0,
          routes: [{ name: 'Home', params: { passenger: data.passenger } }],
        });
      } else {
        Alert.alert('Error', data.error || 'Could not save profile.');
      }
    } catch (e) {
      Alert.alert('Error', 'Connection failed. Please try again.');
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
      <View style={styles.glow} />

      <Animated.View
        style={[styles.content, { opacity: fadeAnim, transform: [{ translateY: slideAnim }] }]}
      >
        {/* Welcome icon */}
        <View style={styles.welcomeIcon}>
          <Ionicons name="person-add" size={44} color={COLORS.primary} />
        </View>

        <Text style={styles.title}>Welcome to Bebaride!</Text>
        <Text style={styles.subtitle}>
          Let's set up your profile.{'\n'}
          <Text style={styles.phoneSub}>{passenger?.phone}</Text>
        </Text>

        {/* Name */}
        <View style={styles.inputGroup}>
          <Text style={styles.label}>Your Name *</Text>
          <View style={styles.inputRow}>
            <Ionicons name="person-outline" size={18} color={COLORS.textMuted} style={styles.inputIcon} />
            <TextInput
              style={styles.input}
              value={name}
              onChangeText={setName}
              placeholder="e.g. John Kamau"
              placeholderTextColor={COLORS.textMuted}
              autoCapitalize="words"
              autoFocus
            />
          </View>
        </View>

        {/* Email (optional) */}
        <View style={styles.inputGroup}>
          <Text style={styles.label}>Email <Text style={styles.optional}>(optional)</Text></Text>
          <View style={styles.inputRow}>
            <Ionicons name="mail-outline" size={18} color={COLORS.textMuted} style={styles.inputIcon} />
            <TextInput
              style={styles.input}
              value={email}
              onChangeText={setEmail}
              placeholder="you@email.com"
              placeholderTextColor={COLORS.textMuted}
              keyboardType="email-address"
              autoCapitalize="none"
            />
          </View>
        </View>

        {/* Continue */}
        <TouchableOpacity
          style={[styles.continueBtn, (!name.trim() || loading) && styles.continueBtnDisabled]}
          onPress={handleContinue}
          disabled={loading || !name.trim()}
        >
          {loading ? (
            <ActivityIndicator color="#fff" />
          ) : (
            <>
              <Text style={styles.continueBtnText}>Get Started</Text>
              <Ionicons name="arrow-forward" size={18} color="#fff" />
            </>
          )}
        </TouchableOpacity>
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
  content: {
    flex: 1, paddingHorizontal: SIZES.padding, justifyContent: 'center',
  },
  welcomeIcon: {
    width: 90, height: 90, borderRadius: 28,
    backgroundColor: COLORS.primaryLight, alignItems: 'center', justifyContent: 'center',
    alignSelf: 'center', marginBottom: 20,
    borderWidth: 1, borderColor: 'rgba(21,112,239,0.25)', ...SHADOWS.medium,
  },
  title: {
    fontSize: SIZES.xxl, fontWeight: '900', color: COLORS.textPrimary,
    textAlign: 'center', marginBottom: 8,
  },
  subtitle: {
    fontSize: SIZES.md, color: COLORS.textMuted, textAlign: 'center',
    lineHeight: 22, marginBottom: 32,
  },
  phoneSub: { color: COLORS.primary, fontWeight: '700' },

  inputGroup: { marginBottom: 16 },
  label: { fontSize: SIZES.sm, color: COLORS.textMuted, fontWeight: '600', marginBottom: 6 },
  optional: { fontWeight: '400', fontStyle: 'italic' },
  inputRow: {
    flexDirection: 'row', alignItems: 'center',
    backgroundColor: COLORS.surfaceElevated, borderRadius: SIZES.radius,
    borderWidth: 1, borderColor: COLORS.border, paddingHorizontal: 12,
  },
  inputIcon: { marginRight: 8 },
  input: { flex: 1, fontSize: SIZES.md, color: COLORS.textPrimary, paddingVertical: 14 },

  continueBtn: {
    backgroundColor: COLORS.primary, borderRadius: SIZES.radiusFull, paddingVertical: 15,
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center',
    gap: 10, marginTop: 8, ...SHADOWS.medium,
  },
  continueBtnDisabled: { opacity: 0.45 },
  continueBtnText: { color: '#fff', fontWeight: '800', fontSize: SIZES.base },
});
