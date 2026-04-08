import React, { useState, useRef, useEffect } from 'react';
import {
  View, Text, StyleSheet, TouchableOpacity,
  StatusBar, TextInput, Animated, ActivityIndicator, Alert,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { COLORS, SIZES, SHADOWS } from '../constants/theme';
import { submitRating, getPassengerSession } from '../services/api';

const STAR_LABELS = ['', 'Terrible', 'Poor', 'Okay', 'Good', 'Excellent!'];
const STAR_COLORS = ['', COLORS.danger, '#E67E22', COLORS.warning, COLORS.success, '#FFD700'];

export default function RatingScreen({ route, navigation }) {
  const { bookingId, bookingRef, pickupName, dropoffName,
          selectedVehicle, totalAmount, distanceKm, durationMinutes,
          paymentMethod, customerPhone, mpesaReceipt } = route.params;

  const [rating, setRating]     = useState(0);
  const [comment, setComment]   = useState('');
  const [submitting, setSubmitting] = useState(false);
  const scaleAnim = useRef(new Animated.Value(0)).current;
  const fadeAnim  = useRef(new Animated.Value(0)).current;
  const starAnims = useRef([1,2,3,4,5].map(() => new Animated.Value(1))).current;

  useEffect(() => {
    Animated.parallel([
      Animated.spring(scaleAnim, { toValue: 1, tension: 55, friction: 8, useNativeDriver: true }),
      Animated.timing(fadeAnim, { toValue: 1, duration: 500, useNativeDriver: true }),
    ]).start();
  }, []);

  const handleStar = (val) => {
    setRating(val);
    // Bounce the selected star
    Animated.sequence([
      Animated.timing(starAnims[val - 1], { toValue: 1.4, duration: 120, useNativeDriver: true }),
      Animated.spring(starAnims[val - 1], { toValue: 1, tension: 80, friction: 5, useNativeDriver: true }),
    ]).start();
  };

  const handleSubmit = async () => {
    if (rating === 0) {
      Alert.alert('Select a Rating', 'Please tap a star to rate your driver.');
      return;
    }
    setSubmitting(true);
    try {
      const session = await getPassengerSession();
      if (!session?.token) {
        goToConfirmation();
        return;
      }
      const data = await submitRating(session.token, bookingId, rating, comment.trim());
      if (data.success) {
        goToConfirmation();
      } else {
        Alert.alert('Note', data.error || 'Rating could not be saved.');
        goToConfirmation();
      }
    } catch (e) {
      goToConfirmation();
    } finally {
      setSubmitting(false);
    }
  };

  const goToConfirmation = () => {
    navigation.navigate('Confirmation', {
      bookingRef, pickupName, dropoffName,
      selectedVehicle, totalAmount, distanceKm,
      durationMinutes, paymentMethod, customerPhone,
    });
  };

  const handleSkip = () => goToConfirmation();

  return (
    <View style={styles.container}>
      <StatusBar barStyle="light-content" />
      <View style={styles.glow} />

      <Animated.View style={[styles.content, { opacity: fadeAnim }]}>
        {/* Icon */}
        <Animated.View style={[styles.topIcon, { transform: [{ scale: scaleAnim }] }]}>
          <Ionicons name="trophy" size={44} color="#FFD700" />
        </Animated.View>

        <Text style={styles.title}>How was your ride?</Text>
        <Text style={styles.subtitle}>
          {pickupName?.split(',')[0]} → {dropoffName?.split(',')[0]}
        </Text>

        {/* Stars */}
        <View style={styles.starsRow}>
          {[1, 2, 3, 4, 5].map((val) => (
            <TouchableOpacity key={val} onPress={() => handleStar(val)} activeOpacity={0.7}>
              <Animated.View style={{ transform: [{ scale: starAnims[val - 1] }] }}>
                <Ionicons
                  name={val <= rating ? 'star' : 'star-outline'}
                  size={42}
                  color={val <= rating ? (STAR_COLORS[rating] || '#FFD700') : COLORS.textMuted}
                />
              </Animated.View>
            </TouchableOpacity>
          ))}
        </View>

        {/* Label */}
        {rating > 0 && (
          <Text style={[styles.ratingLabel, { color: STAR_COLORS[rating] }]}>
            {STAR_LABELS[rating]}
          </Text>
        )}

        {/* Comment */}
        <View style={styles.commentBox}>
          <TextInput
            style={styles.commentInput}
            placeholder="Tell us more (optional)…"
            placeholderTextColor={COLORS.textMuted}
            value={comment}
            onChangeText={setComment}
            multiline
            maxLength={300}
          />
        </View>

        {/* Submit */}
        <TouchableOpacity
          style={[styles.submitBtn, (rating === 0 || submitting) && { opacity: 0.45 }]}
          onPress={handleSubmit}
          disabled={rating === 0 || submitting}
        >
          {submitting ? (
            <ActivityIndicator color="#fff" />
          ) : (
            <>
              <Ionicons name="send" size={18} color="#fff" />
              <Text style={styles.submitBtnText}>Submit Rating</Text>
            </>
          )}
        </TouchableOpacity>

        {/* Skip */}
        <TouchableOpacity style={styles.skipBtn} onPress={handleSkip}>
          <Text style={styles.skipBtnText}>Skip for now</Text>
        </TouchableOpacity>
      </Animated.View>
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },
  glow: {
    position: 'absolute', top: -80, alignSelf: 'center',
    width: 300, height: 300, borderRadius: 150,
    backgroundColor: 'rgba(255,215,0,0.05)',
  },
  content: { flex: 1, paddingHorizontal: SIZES.padding, justifyContent: 'center', alignItems: 'center' },

  topIcon: {
    width: 90, height: 90, borderRadius: 28,
    backgroundColor: 'rgba(255,215,0,0.1)', alignItems: 'center',
    justifyContent: 'center', marginBottom: 20,
    borderWidth: 1, borderColor: 'rgba(255,215,0,0.2)', ...SHADOWS.medium,
  },
  title: { fontSize: SIZES.xxl, fontWeight: '900', color: COLORS.textPrimary, textAlign: 'center', marginBottom: 8 },
  subtitle: { fontSize: SIZES.md, color: COLORS.textMuted, textAlign: 'center', marginBottom: 28 },

  starsRow: { flexDirection: 'row', gap: 12, marginBottom: 12 },
  ratingLabel: { fontSize: SIZES.lg, fontWeight: '800', marginBottom: 20 },

  commentBox: {
    width: '100%', backgroundColor: COLORS.surface, borderRadius: SIZES.radius,
    borderWidth: 1, borderColor: COLORS.border, paddingHorizontal: 14,
    paddingVertical: 10, marginBottom: 20, minHeight: 80,
  },
  commentInput: { fontSize: SIZES.md, color: COLORS.textPrimary, textAlignVertical: 'top' },

  submitBtn: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 10,
    backgroundColor: COLORS.primary, borderRadius: SIZES.radiusFull,
    paddingVertical: 15, width: '100%', ...SHADOWS.medium,
  },
  submitBtnText: { color: '#fff', fontWeight: '800', fontSize: SIZES.base },

  skipBtn: { paddingVertical: 14, marginTop: 8 },
  skipBtnText: { fontSize: SIZES.md, color: COLORS.textMuted, fontWeight: '600' },
});
