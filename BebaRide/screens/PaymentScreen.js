import React, { useState, useEffect, useRef } from 'react';
import {
  View, Text, StyleSheet, TouchableOpacity,
  StatusBar, ActivityIndicator, Animated, Alert,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { COLORS, SIZES, SHADOWS } from '../constants/theme';
import { initiateMpesaPayment, checkPaymentStatus } from '../services/api';

const POLL_INTERVAL = 4000;
const MAX_POLLS     = 30; // 2 minutes max

export default function PaymentScreen({ route, navigation }) {
  const { bookingId, totalAmount, customerPhone, bookingRef,
          pickupName, dropoffName, selectedVehicle, distanceKm,
          durationMinutes, paymentMethod } = route.params;

  const [stage, setStage]     = useState('initiating'); // initiating | waiting | success | failed
  const [receipt, setReceipt] = useState(null);
  const [checkoutId, setCheckoutId] = useState(null);
  const pollCount = useRef(0);
  const pollTimer = useRef(null);
  const pulseAnim = useRef(new Animated.Value(1)).current;
  const fadeAnim  = useRef(new Animated.Value(0)).current;

  useEffect(() => {
    Animated.timing(fadeAnim, { toValue: 1, duration: 500, useNativeDriver: true }).start();
    startPayment();
    return () => clearInterval(pollTimer.current);
  }, []);

  // Pulse animation for the phone icon
  useEffect(() => {
    if (stage === 'waiting') {
      const pulse = Animated.loop(
        Animated.sequence([
          Animated.timing(pulseAnim, { toValue: 1.15, duration: 800, useNativeDriver: true }),
          Animated.timing(pulseAnim, { toValue: 1,    duration: 800, useNativeDriver: true }),
        ])
      );
      pulse.start();
      return () => pulse.stop();
    }
  }, [stage]);

  const startPayment = async () => {
    try {
      const data = await initiateMpesaPayment(customerPhone, totalAmount, bookingId);
      if (data.success) {
        setCheckoutId(data.checkout_request_id);
        setStage('waiting');
        startPolling(data.checkout_request_id);
      } else {
        setStage('failed');
        Alert.alert('M-Pesa Error', data.error || 'Could not initiate payment.');
      }
    } catch (e) {
      setStage('failed');
      Alert.alert('Connection Error', 'Could not reach payment server.');
    }
  };

  const startPolling = (cid) => {
    pollCount.current = 0;
    pollTimer.current = setInterval(async () => {
      pollCount.current += 1;
      if (pollCount.current >= MAX_POLLS) {
        clearInterval(pollTimer.current);
        setStage('failed');
        return;
      }
      try {
        const data = await checkPaymentStatus(cid);
        if (data.success) {
          if (data.status === 'completed') {
            clearInterval(pollTimer.current);
            setReceipt(data.receipt);
            setStage('success');
          } else if (data.status === 'failed') {
            clearInterval(pollTimer.current);
            setStage('failed');
          }
        }
      } catch { /* continue polling */ }
    }, POLL_INTERVAL);
  };

  const handleDone = () => {
    navigation.navigate('Rating', {
      bookingId, bookingRef, pickupName, dropoffName,
      selectedVehicle, totalAmount, distanceKm, durationMinutes,
      paymentMethod, customerPhone, mpesaReceipt: receipt,
    });
  };

  const handleRetry = () => {
    setStage('initiating');
    startPayment();
  };

  const handleSkipToConfirmation = () => {
    navigation.navigate('Confirmation', {
      bookingRef, pickupName, dropoffName,
      selectedVehicle, totalAmount, distanceKm,
      durationMinutes, paymentMethod, customerPhone,
    });
  };

  return (
    <View style={styles.container}>
      <StatusBar barStyle="light-content" />
      <View style={styles.glow} />

      <Animated.View style={[styles.content, { opacity: fadeAnim }]}>

        {/* ─── INITIATING ───────────────────────── */}
        {stage === 'initiating' && (
          <View style={styles.center}>
            <ActivityIndicator size="large" color={COLORS.primary} />
            <Text style={styles.stageTitle}>Sending to your phone...</Text>
            <Text style={styles.stageSubtitle}>
              An M-Pesa prompt is being sent to{'\n'}{customerPhone}
            </Text>
          </View>
        )}

        {/* ─── WAITING FOR PIN ──────────────────── */}
        {stage === 'waiting' && (
          <View style={styles.center}>
            <Animated.View style={[styles.phoneCircle, { transform: [{ scale: pulseAnim }] }]}>
              <Ionicons name="phone-portrait" size={48} color="#4CAF50" />
            </Animated.View>
            <Text style={styles.stageTitle}>Enter your M-Pesa PIN</Text>
            <Text style={styles.stageSubtitle}>
              Check your phone for the M-Pesa prompt{'\n'}and enter your PIN to pay
            </Text>
            <View style={styles.amountBadge}>
              <Text style={styles.amountLabel}>AMOUNT</Text>
              <Text style={styles.amountValue}>KES {totalAmount?.toLocaleString()}</Text>
            </View>
            <ActivityIndicator color={COLORS.textMuted} style={{ marginTop: 20 }} />
            <Text style={styles.waitingText}>Waiting for confirmation...</Text>
          </View>
        )}

        {/* ─── SUCCESS ──────────────────────────── */}
        {stage === 'success' && (
          <View style={styles.center}>
            <View style={styles.successCircle}>
              <Ionicons name="checkmark" size={50} color="#fff" />
            </View>
            <Text style={styles.stageTitle}>Payment Received!</Text>
            <Text style={styles.stageSubtitle}>
              KES {totalAmount?.toLocaleString()} paid via M-Pesa
            </Text>
            {receipt && (
              <View style={styles.receiptBadge}>
                <Ionicons name="receipt-outline" size={16} color={COLORS.success} />
                <Text style={styles.receiptText}>Receipt: {receipt}</Text>
              </View>
            )}
            <TouchableOpacity style={styles.doneBtn} onPress={handleDone}>
              <Text style={styles.doneBtnText}>Rate Your Driver</Text>
              <Ionicons name="star" size={18} color="#fff" />
            </TouchableOpacity>
          </View>
        )}

        {/* ─── FAILED ───────────────────────────── */}
        {stage === 'failed' && (
          <View style={styles.center}>
            <View style={styles.failCircle}>
              <Ionicons name="close" size={50} color="#fff" />
            </View>
            <Text style={styles.stageTitle}>Payment Failed</Text>
            <Text style={styles.stageSubtitle}>
              The M-Pesa payment was declined or timed out.{'\n'}You can try again or pay in cash.
            </Text>
            <TouchableOpacity style={styles.retryBtn} onPress={handleRetry}>
              <Ionicons name="refresh" size={18} color="#fff" />
              <Text style={styles.retryBtnText}>Try Again</Text>
            </TouchableOpacity>
            <TouchableOpacity style={styles.skipBtn} onPress={handleSkipToConfirmation}>
              <Text style={styles.skipBtnText}>Pay in Cash Instead</Text>
            </TouchableOpacity>
          </View>
        )}
      </Animated.View>
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },
  glow: {
    position: 'absolute', top: -100, alignSelf: 'center',
    width: 350, height: 350, borderRadius: 175,
    backgroundColor: 'rgba(76,175,80,0.06)',
  },
  content: { flex: 1, justifyContent: 'center', paddingHorizontal: SIZES.padding },
  center: { alignItems: 'center' },

  phoneCircle: {
    width: 110, height: 110, borderRadius: 55,
    backgroundColor: 'rgba(76,175,80,0.12)', alignItems: 'center',
    justifyContent: 'center', marginBottom: 24,
    borderWidth: 2, borderColor: 'rgba(76,175,80,0.25)',
  },
  stageTitle: { fontSize: SIZES.xxl, fontWeight: '800', color: COLORS.textPrimary, textAlign: 'center', marginBottom: 10 },
  stageSubtitle: { fontSize: SIZES.md, color: COLORS.textMuted, textAlign: 'center', lineHeight: 22 },

  amountBadge: {
    marginTop: 24, backgroundColor: COLORS.surface, borderRadius: SIZES.radius,
    paddingVertical: 16, paddingHorizontal: 32, alignItems: 'center',
    borderWidth: 1, borderColor: COLORS.border, ...SHADOWS.small,
  },
  amountLabel: { fontSize: SIZES.xs, color: COLORS.textMuted, letterSpacing: 1.5, fontWeight: '700' },
  amountValue: { fontSize: SIZES.xxxl, fontWeight: '900', color: '#4CAF50', marginTop: 4 },

  waitingText: { fontSize: SIZES.sm, color: COLORS.textMuted, marginTop: 10 },

  successCircle: {
    width: 90, height: 90, borderRadius: 45,
    backgroundColor: COLORS.success, alignItems: 'center',
    justifyContent: 'center', marginBottom: 20, ...SHADOWS.large,
  },
  receiptBadge: {
    flexDirection: 'row', alignItems: 'center', gap: 8,
    backgroundColor: 'rgba(39,174,96,0.1)', borderRadius: 10,
    paddingHorizontal: 14, paddingVertical: 8, marginTop: 16,
    borderWidth: 1, borderColor: 'rgba(39,174,96,0.2)',
  },
  receiptText: { fontSize: SIZES.md, color: COLORS.success, fontWeight: '700' },

  doneBtn: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 10,
    backgroundColor: COLORS.primary, borderRadius: SIZES.radiusFull,
    paddingVertical: 15, width: '100%', marginTop: 28, ...SHADOWS.medium,
  },
  doneBtnText: { color: '#fff', fontWeight: '800', fontSize: SIZES.base },

  failCircle: {
    width: 90, height: 90, borderRadius: 45,
    backgroundColor: COLORS.danger, alignItems: 'center',
    justifyContent: 'center', marginBottom: 20, ...SHADOWS.large,
  },
  retryBtn: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 10,
    backgroundColor: '#4CAF50', borderRadius: SIZES.radiusFull,
    paddingVertical: 15, width: '100%', marginTop: 28, ...SHADOWS.medium,
  },
  retryBtnText: { color: '#fff', fontWeight: '800', fontSize: SIZES.base },
  skipBtn: { paddingVertical: 14, marginTop: 10 },
  skipBtnText: { fontSize: SIZES.md, color: COLORS.textMuted, fontWeight: '600' },
});
