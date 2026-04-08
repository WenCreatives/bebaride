import React, { useState, useEffect, useRef } from 'react';
import {
  View, Text, StyleSheet, TouchableOpacity,
  Modal, Animated, Alert,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { COLORS, SIZES, SHADOWS } from '../constants/theme';
import { acceptBooking } from '../services/api';

const COUNTDOWN_SECONDS = 30;

export default function IncomingBookingModal({ visible, booking, driver, onAccepted, onDeclined }) {
  const [countdown, setCountdown] = useState(COUNTDOWN_SECONDS);
  const [accepting, setAccepting] = useState(false);
  const slideAnim = useRef(new Animated.Value(400)).current;
  const timerRef  = useRef(null);
  const progressAnim = useRef(new Animated.Value(1)).current;

  useEffect(() => {
    if (visible && booking) {
      setCountdown(COUNTDOWN_SECONDS);
      setAccepting(false);
      // Slide up
      Animated.spring(slideAnim, { toValue: 0, useNativeDriver: true, tension: 65, friction: 10 }).start();
      // Progress bar
      progressAnim.setValue(1);
      Animated.timing(progressAnim, { toValue: 0, duration: COUNTDOWN_SECONDS * 1000, useNativeDriver: false }).start();
      // Countdown
      timerRef.current = setInterval(() => {
        setCountdown((c) => {
          if (c <= 1) {
            clearInterval(timerRef.current);
            slideDown(() => onDeclined());
            return 0;
          }
          return c - 1;
        });
      }, 1000);
    } else {
      clearInterval(timerRef.current);
      progressAnim.stopAnimation();
    }
    return () => clearInterval(timerRef.current);
  }, [visible, booking]);

  const slideDown = (cb) => {
    Animated.timing(slideAnim, { toValue: 400, duration: 250, useNativeDriver: true }).start(cb);
  };

  const handleAccept = async () => {
    if (!booking || !driver) return;
    clearInterval(timerRef.current);
    progressAnim.stopAnimation();
    setAccepting(true);
    try {
      const data = await acceptBooking(driver.driver_id, driver.token, booking.id);
      if (data.success) {
        slideDown(() => onAccepted(data.booking || booking));
      } else {
        Alert.alert('Failed', data.error || 'Could not accept booking.');
        slideDown(() => onDeclined());
      }
    } catch (e) {
      Alert.alert('Error', 'Connection failed. Booking may have been taken.');
      slideDown(() => onDeclined());
    }
  };

  const handleDecline = () => {
    clearInterval(timerRef.current);
    progressAnim.stopAnimation();
    slideDown(() => onDeclined());
  };

  if (!booking) return null;

  const progressWidth = progressAnim.interpolate({
    inputRange: [0, 1],
    outputRange: ['0%', '100%'],
  });

  const progressColor = progressAnim.interpolate({
    inputRange: [0, 0.3, 1],
    outputRange: [COLORS.danger, COLORS.warning, COLORS.primary],
  });

  return (
    <Modal visible={visible} transparent animationType="none" onRequestClose={handleDecline}>
      <View style={styles.backdrop}>
        <Animated.View style={[styles.card, { transform: [{ translateY: slideAnim }] }]}>
          {/* Progress bar */}
          <View style={styles.progressTrack}>
            <Animated.View style={[styles.progressBar, { width: progressWidth, backgroundColor: progressColor }]} />
          </View>

          {/* Header */}
          <View style={styles.cardHeader}>
            <View style={styles.newRidePill}>
              <Ionicons name="flash" size={12} color={COLORS.primary} />
              <Text style={styles.newRideText}>NEW RIDE REQUEST</Text>
            </View>
            <View style={styles.countdown}>
              <Text style={[styles.countdownNum, countdown <= 10 && { color: COLORS.danger }]}>
                {countdown}s
              </Text>
            </View>
          </View>

          {/* Route */}
          <View style={styles.routeBlock}>
            <View style={styles.routeRow}>
              <View style={styles.dotGreen} />
              <View style={styles.routeLineVert} />
              <View style={styles.dotRed} />
            </View>
            <View style={styles.routeText}>
              <Text style={styles.routeLocation} numberOfLines={2}>{booking.pickup_location}</Text>
              <Text style={styles.routeDistance}>
                {parseFloat(booking.distance_km || 0).toFixed(1)} km · ~{Math.round(booking.duration_minutes || 0)} min drive
              </Text>
              <Text style={styles.routeLocation} numberOfLines={2}>{booking.dropoff_location}</Text>
            </View>
          </View>

          {/* Fare + Payment */}
          <View style={styles.fareRow}>
            <View style={styles.fareBlock}>
              <Text style={styles.fareAmount}>KES {parseInt(booking.total_amount || 0).toLocaleString()}</Text>
              <Text style={styles.fareLabel}>Estimated Fare</Text>
            </View>
            <View style={styles.payBadge}>
              <Ionicons
                name={booking.payment_method === 'mpesa' ? 'phone-portrait-outline' : 'cash-outline'}
                size={14}
                color={COLORS.textMuted}
              />
              <Text style={styles.payText}>{(booking.payment_method || 'cash').toUpperCase()}</Text>
            </View>
          </View>

          {/* Customer */}
          <View style={styles.customerRow}>
            <Ionicons name="person-circle-outline" size={32} color={COLORS.textMuted} />
            <View>
              <Text style={styles.customerName}>{booking.customer_name}</Text>
              <Text style={styles.customerMeta}>{booking.passengers || 1} passenger{booking.passengers > 1 ? 's' : ''}</Text>
            </View>
          </View>

          {/* Actions */}
          <View style={styles.actions}>
            <TouchableOpacity style={styles.declineBtn} onPress={handleDecline}>
              <Ionicons name="close" size={22} color={COLORS.danger} />
              <Text style={styles.declineBtnText}>DECLINE</Text>
            </TouchableOpacity>
            <TouchableOpacity
              style={[styles.acceptBtn, accepting && { opacity: 0.7 }]}
              onPress={handleAccept}
              disabled={accepting}
            >
              <Ionicons name="checkmark" size={22} color="#fff" />
              <Text style={styles.acceptBtnText}>{accepting ? 'ACCEPTING...' : 'ACCEPT'}</Text>
            </TouchableOpacity>
          </View>
        </Animated.View>
      </View>
    </Modal>
  );
}

const styles = StyleSheet.create({
  backdrop: {
    flex: 1, justifyContent: 'flex-end', backgroundColor: 'rgba(0,0,0,0.6)',
  },
  card: {
    backgroundColor: COLORS.surface, borderTopLeftRadius: 28, borderTopRightRadius: 28,
    paddingBottom: 40, overflow: 'hidden', ...SHADOWS.large,
  },
  progressTrack: { height: 4, backgroundColor: COLORS.border },
  progressBar: { height: 4 },

  cardHeader: {
    flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center',
    paddingHorizontal: SIZES.padding, paddingTop: 18, paddingBottom: 14,
    borderBottomWidth: 1, borderBottomColor: COLORS.border,
  },
  newRidePill: {
    flexDirection: 'row', alignItems: 'center', gap: 5,
    backgroundColor: COLORS.primaryLight, borderRadius: 20, paddingHorizontal: 12, paddingVertical: 5,
    borderWidth: 1, borderColor: 'rgba(39,174,96,0.25)',
  },
  newRideText: { fontSize: SIZES.sm, color: COLORS.primary, fontWeight: '700', letterSpacing: 0.5 },
  countdown: {
    width: 44, height: 44, borderRadius: 22, borderWidth: 2, borderColor: COLORS.border,
    alignItems: 'center', justifyContent: 'center',
  },
  countdownNum: { fontSize: SIZES.base, fontWeight: '800', color: COLORS.textPrimary },

  routeBlock: {
    flexDirection: 'row', paddingHorizontal: SIZES.padding, paddingVertical: 16, gap: 12,
    borderBottomWidth: 1, borderBottomColor: COLORS.border,
  },
  routeRow: { alignItems: 'center', paddingTop: 4 },
  dotGreen: { width: 10, height: 10, borderRadius: 5, backgroundColor: COLORS.success },
  routeLineVert: { width: 1.5, flex: 1, backgroundColor: COLORS.border, marginVertical: 4, minHeight: 24 },
  dotRed: { width: 10, height: 10, borderRadius: 5, backgroundColor: COLORS.danger },
  routeText: { flex: 1, justifyContent: 'space-between' },
  routeLocation: { fontSize: SIZES.md, color: COLORS.textPrimary, fontWeight: '600' },
  routeDistance: { fontSize: SIZES.sm, color: COLORS.textMuted, marginVertical: 6 },

  fareRow: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between',
    paddingHorizontal: SIZES.padding, paddingVertical: 14,
    borderBottomWidth: 1, borderBottomColor: COLORS.border,
  },
  fareBlock: {},
  fareAmount: { fontSize: SIZES.xxl, fontWeight: '900', color: COLORS.primary },
  fareLabel: { fontSize: SIZES.sm, color: COLORS.textMuted, marginTop: 2 },
  payBadge: {
    flexDirection: 'row', alignItems: 'center', gap: 5,
    backgroundColor: COLORS.surfaceElevated, borderRadius: 8, paddingHorizontal: 10, paddingVertical: 6,
    borderWidth: 1, borderColor: COLORS.border,
  },
  payText: { fontSize: SIZES.sm, color: COLORS.textMuted, fontWeight: '600' },

  customerRow: {
    flexDirection: 'row', alignItems: 'center', gap: 12,
    paddingHorizontal: SIZES.padding, paddingVertical: 14,
    borderBottomWidth: 1, borderBottomColor: COLORS.border,
  },
  customerName: { fontSize: SIZES.md, color: COLORS.textPrimary, fontWeight: '600' },
  customerMeta: { fontSize: SIZES.sm, color: COLORS.textMuted, marginTop: 2 },

  actions: {
    flexDirection: 'row', paddingHorizontal: SIZES.padding, paddingTop: 20, gap: 12,
  },
  declineBtn: {
    flex: 1, flexDirection: 'row', alignItems: 'center', justifyContent: 'center',
    gap: 6, borderRadius: SIZES.radiusFull, paddingVertical: 16,
    borderWidth: 2, borderColor: COLORS.danger,
  },
  declineBtnText: { color: COLORS.danger, fontWeight: '700', fontSize: SIZES.base },
  acceptBtn: {
    flex: 2, flexDirection: 'row', alignItems: 'center', justifyContent: 'center',
    gap: 6, borderRadius: SIZES.radiusFull, paddingVertical: 16,
    backgroundColor: COLORS.primary, ...SHADOWS.medium,
  },
  acceptBtnText: { color: '#fff', fontWeight: '800', fontSize: SIZES.base, letterSpacing: 0.5 },
});
