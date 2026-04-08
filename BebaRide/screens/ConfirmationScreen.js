import React, { useEffect, useRef } from 'react';
import {
  View, Text, StyleSheet, TouchableOpacity,
  StatusBar, Animated, Linking, Share, ScrollView,
} from 'react-native';
import { Ionicons, MaterialCommunityIcons } from '@expo/vector-icons';
import { COLORS, SIZES, SHADOWS } from '../constants/theme';

const WHATSAPP_NUMBER = '254721459378';

const PAYMENT_ICONS = {
  mpesa: { name: 'phone-portrait-outline', lib: 'Ionicons', color: '#4CAF50' },
  cash: { name: 'cash-outline', lib: 'Ionicons', color: COLORS.textSecondary },
  card: { name: 'card-outline', lib: 'Ionicons', color: COLORS.primary },
};

export default function ConfirmationScreen({ route, navigation }) {
  const {
    bookingRef, pickupName, dropoffName,
    selectedVehicle, totalAmount, distanceKm,
    durationMinutes, paymentMethod, customerPhone,
  } = route.params;

  const scaleAnim = useRef(new Animated.Value(0)).current;
  const fadeAnim = useRef(new Animated.Value(0)).current;
  const slideAnim = useRef(new Animated.Value(40)).current;

  useEffect(() => {
    Animated.sequence([
      Animated.spring(scaleAnim, { toValue: 1, useNativeDriver: true, tension: 60, friction: 7 }),
      Animated.parallel([
        Animated.timing(fadeAnim, { toValue: 1, duration: 400, useNativeDriver: true }),
        Animated.spring(slideAnim, { toValue: 0, useNativeDriver: true, tension: 55, friction: 9 }),
      ]),
    ]).start();
  }, []);

  const handleWhatsApp = () => {
    const message = `Hello! I have a booking with Bebaride.\n\nRef: ${bookingRef}\nFrom: ${pickupName}\nTo: ${dropoffName}\nVehicle: ${selectedVehicle?.display_name}\nTotal: KES ${totalAmount?.toLocaleString()}\n\nPlease confirm my booking.`;
    const url = `whatsapp://send?phone=${WHATSAPP_NUMBER}&text=${encodeURIComponent(message)}`;
    Linking.openURL(url).catch(() =>
      Linking.openURL(`https://wa.me/${WHATSAPP_NUMBER}?text=${encodeURIComponent(message)}`)
    );
  };

  const handleShare = async () => {
    await Share.share({
      message: `I just booked a ride with Bebaride!\nRef: ${bookingRef}\nFrom: ${pickupName}\nTo: ${dropoffName}\nKES ${totalAmount?.toLocaleString()}`,
    });
  };

  const paymentIcon = PAYMENT_ICONS[paymentMethod] || PAYMENT_ICONS.cash;

  return (
    <View style={styles.container}>
      <StatusBar barStyle="light-content" />
      <View style={styles.glowTop} />

      <ScrollView contentContainerStyle={styles.content} showsVerticalScrollIndicator={false}>
        {/* Success circle */}
        <Animated.View style={[styles.successCircle, { transform: [{ scale: scaleAnim }] }]}>
          <Ionicons name="checkmark" size={50} color="#fff" />
        </Animated.View>

        <Animated.View style={{ opacity: fadeAnim, transform: [{ translateY: slideAnim }] }}>
          <Text style={styles.successTitle}>Ride Confirmed!</Text>
          <Text style={styles.successSubtitle}>
            Your booking is confirmed. A driver will be assigned shortly.
          </Text>

          {/* Booking Ref */}
          <View style={styles.refCard}>
            <Text style={styles.refLabel}>BOOKING REFERENCE</Text>
            <Text style={styles.refNumber}>{bookingRef}</Text>
          </View>

          {/* Details Card */}
          <View style={styles.detailsCard}>
            <DetailRow
              iconName="location-outline"
              label="Pickup"
              value={pickupName.split(',').slice(0, 2).join(',')}
            />
            <DetailRow
              iconName="flag-outline"
              label="Drop-off"
              value={dropoffName.split(',').slice(0, 2).join(',')}
            />
            <DetailRow
              iconName="car-outline"
              label="Vehicle"
              value={selectedVehicle?.display_name}
            />
            <DetailRow
              iconName="navigate-outline"
              label="Route"
              value={`${distanceKm?.toFixed(1)} km · ~${Math.round(durationMinutes)} min`}
            />
            <DetailRow
              iconName={paymentIcon.name}
              iconColor={paymentIcon.color}
              label="Payment"
              value={paymentMethod?.charAt(0).toUpperCase() + paymentMethod?.slice(1)}
              last
            />
            <View style={styles.totalRow}>
              <Text style={styles.totalLabel}>Total Fare</Text>
              <Text style={styles.totalAmount}>KES {totalAmount?.toLocaleString()}</Text>
            </View>
          </View>

          {/* Chat with Driver */}
          <TouchableOpacity
            style={styles.chatBtn}
            onPress={() => navigation.navigate('Chat', {
              bookingId: route.params?.bookingId,
              driverName: route.params?.driverName || 'Driver',
              driverPhone: route.params?.driverPhone,
            })}
          >
            <Ionicons name="chatbubble-ellipses" size={20} color="#fff" />
            <Text style={styles.chatBtnText}>Chat with Driver</Text>
          </TouchableOpacity>

          {/* WhatsApp */}
          <TouchableOpacity style={styles.whatsappBtn} onPress={handleWhatsApp}>
            <MaterialCommunityIcons name="whatsapp" size={22} color="#fff" />
            <Text style={styles.whatsappText}>Contact via WhatsApp</Text>
          </TouchableOpacity>

          {/* Share */}
          <TouchableOpacity style={styles.shareBtn} onPress={handleShare}>
            <Ionicons name="share-social-outline" size={18} color={COLORS.textPrimary} />
            <Text style={styles.shareBtnText}>Share Booking</Text>
          </TouchableOpacity>

          {/* Home */}
          <TouchableOpacity
            style={styles.homeBtn}
            onPress={() => navigation.reset({ index: 0, routes: [{ name: 'Home' }] })}
          >
            <Ionicons name="home-outline" size={16} color={COLORS.textMuted} />
            <Text style={styles.homeBtnText}>Back to Home</Text>
          </TouchableOpacity>
        </Animated.View>
      </ScrollView>
    </View>
  );
}

function DetailRow({ iconName, iconColor, label, value, last }) {
  return (
    <View style={[detailStyles.row, !last && detailStyles.border]}>
      <View style={detailStyles.iconBox}>
        <Ionicons name={iconName} size={16} color={iconColor || COLORS.textSecondary} />
      </View>
      <View style={{ flex: 1 }}>
        <Text style={detailStyles.label}>{label}</Text>
        <Text style={detailStyles.value} numberOfLines={2}>{value}</Text>
      </View>
    </View>
  );
}

const detailStyles = StyleSheet.create({
  row: { flexDirection: 'row', alignItems: 'flex-start', paddingVertical: 10, gap: 12 },
  border: { borderBottomWidth: 1, borderBottomColor: COLORS.border },
  iconBox: {
    width: 32, height: 32, borderRadius: 8, backgroundColor: COLORS.surfaceElevated,
    alignItems: 'center', justifyContent: 'center', marginTop: 2,
  },
  label: { fontSize: SIZES.xs, color: COLORS.textMuted, fontWeight: '600', textTransform: 'uppercase', letterSpacing: 0.5, marginBottom: 2 },
  value: { fontSize: SIZES.sm, color: COLORS.textPrimary, fontWeight: '500' },
});

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },
  glowTop: {
    position: 'absolute', top: -100, alignSelf: 'center',
    width: 300, height: 300, borderRadius: 150,
    backgroundColor: 'rgba(21,112,239,0.1)',
  },
  content: { paddingHorizontal: SIZES.padding, paddingTop: 60, paddingBottom: 50 },

  successCircle: {
    width: 90, height: 90, borderRadius: 45,
    backgroundColor: COLORS.success, alignSelf: 'center',
    alignItems: 'center', justifyContent: 'center', marginBottom: 20, ...SHADOWS.large,
  },
  successTitle: { fontSize: SIZES.xxxl, fontWeight: '800', color: COLORS.textPrimary, textAlign: 'center', marginBottom: 8 },
  successSubtitle: { fontSize: SIZES.md, color: COLORS.textSecondary, textAlign: 'center', marginBottom: 24, lineHeight: 22 },

  refCard: {
    backgroundColor: 'rgba(21,112,239,0.08)', borderRadius: SIZES.radius,
    paddingVertical: 14, paddingHorizontal: 20, alignItems: 'center', marginBottom: 16,
    borderWidth: 1, borderColor: 'rgba(21,112,239,0.2)',
  },
  refLabel: { fontSize: SIZES.xs, color: COLORS.primary, fontWeight: '700', letterSpacing: 1.5, marginBottom: 4 },
  refNumber: { fontSize: SIZES.xxl, fontWeight: '900', color: COLORS.primary, letterSpacing: 3 },

  detailsCard: {
    backgroundColor: COLORS.surface, borderRadius: SIZES.radius,
    borderWidth: 1, borderColor: COLORS.border, padding: 16, marginBottom: 16, ...SHADOWS.small,
  },
  totalRow: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', paddingTop: 12 },
  totalLabel: { fontSize: SIZES.sm, color: COLORS.textMuted, fontWeight: '600' },
  totalAmount: { fontSize: SIZES.xl, fontWeight: '800', color: COLORS.primary },

  whatsappBtn: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 10,
    backgroundColor: '#25D366', borderRadius: SIZES.radiusFull,
    paddingVertical: 14, marginBottom: 10, ...SHADOWS.small,
  },
  whatsappText: { color: '#fff', fontWeight: '700', fontSize: SIZES.base },

  chatBtn: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 10,
    backgroundColor: COLORS.primary, borderRadius: SIZES.radiusFull,
    paddingVertical: 14, marginBottom: 10, ...SHADOWS.small,
  },
  chatBtnText: { color: '#fff', fontWeight: '700', fontSize: SIZES.base },

  shareBtn: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8,
    borderRadius: SIZES.radiusFull, paddingVertical: 14, marginBottom: 10,
    borderWidth: 1.5, borderColor: COLORS.border,
  },
  shareBtnText: { color: COLORS.textPrimary, fontWeight: '600', fontSize: SIZES.md },

  homeBtn: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 6, paddingVertical: 14 },
  homeBtnText: { color: COLORS.textMuted, fontWeight: '500', fontSize: SIZES.md },
});
