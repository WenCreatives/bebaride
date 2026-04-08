import React, { useState } from 'react';
import {
  View, Text, StyleSheet, TouchableOpacity, TextInput,
  ScrollView, ActivityIndicator, StatusBar, KeyboardAvoidingView, Platform, Alert,
} from 'react-native';
import { Ionicons, MaterialIcons, FontAwesome5 } from '@expo/vector-icons';
import { COLORS, SIZES, SHADOWS } from '../constants/theme';
import { submitBooking } from '../services/api';

const PAYMENT_METHODS = [
  { id: 'mpesa', label: 'M-Pesa', desc: 'Pay via Mpesa on pick-up', icon: 'phone-portrait-outline', lib: 'Ionicons', color: '#4CAF50' },
  { id: 'cash', label: 'Cash', desc: 'Pay driver in cash', icon: 'cash-outline', lib: 'Ionicons', color: COLORS.textSecondary },
  { id: 'card', label: 'Card', desc: 'Pay by card on arrival', icon: 'card-outline', lib: 'Ionicons', color: COLORS.primary },
];

export default function BookingScreen({ route, navigation }) {
  const {
    pickupName, dropoffName,
    pickupLat, pickupLng, dropoffLat, dropoffLng,
    distanceKm, durationMinutes,
    selectedVehicle, baseFare, pricePerKm, totalAmount,
  } = route.params;

  const [name, setName] = useState('');
  const [phone, setPhone] = useState('');
  const [email, setEmail] = useState('');
  const [instructions, setInstructions] = useState('');
  const [passengers, setPassengers] = useState('1');
  const [paymentMethod, setPaymentMethod] = useState('mpesa');
  const [submitting, setSubmitting] = useState(false);

  const validate = () => {
    if (!name.trim()) { Alert.alert('Required', 'Please enter your full name.'); return false; }
    if (!phone.trim() || phone.length < 9) { Alert.alert('Required', 'Please enter a valid phone number.'); return false; }
    if (!email.trim() || !email.includes('@')) { Alert.alert('Required', 'Please enter a valid email address.'); return false; }
    return true;
  };

  const handleConfirm = async () => {
    if (!validate()) return;
    setSubmitting(true);
    try {
      const today = new Date();
      const data = await submitBooking({
        pickup_location: pickupName,
        dropoff_location: dropoffName,
        pickup_lat: pickupLat, pickup_lng: pickupLng,
        dropoff_lat: dropoffLat, dropoff_lng: dropoffLng,
        pickup_date: today.toISOString().split('T')[0],
        pickup_time: today.toTimeString().split(' ')[0].substring(0, 5),
        passengers,
        customer_name: name, customer_phone: phone, customer_email: email,
        instructions,
        payment_method: paymentMethod,
        selected_vehicle: selectedVehicle.category_name,
        distance_km: distanceKm, duration_minutes: durationMinutes,
        total_amount: totalAmount, base_fare: baseFare, price_per_km: pricePerKm,
      });

      if (data.success) {
        const sharedParams = {
          bookingId: data.booking_id,
          bookingRef: data.booking_ref,
          pickupName, dropoffName, selectedVehicle, totalAmount,
          distanceKm, durationMinutes, paymentMethod, customerPhone: phone,
        };

        if (paymentMethod === 'mpesa') {
          // M-Pesa: go to payment screen first, then rating, then confirmation
          navigation.navigate('Payment', sharedParams);
        } else {
          // Cash/Card: skip payment, go to rating, then confirmation
          navigation.navigate('Rating', sharedParams);
        }
      } else {
        Alert.alert('Booking Failed', data.error || 'Something went wrong. Please try again.');
      }
    } catch (e) {
      Alert.alert('Error', 'Could not connect to the server. Please check your connection.');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <KeyboardAvoidingView
      style={{ flex: 1, backgroundColor: COLORS.background }}
      behavior={Platform.OS === 'ios' ? 'padding' : undefined}
    >
      <StatusBar barStyle="light-content" />

      {/* Header */}
      <View style={styles.header}>
        <TouchableOpacity onPress={() => navigation.goBack()} style={styles.backBtn}>
          <Ionicons name="arrow-back" size={22} color={COLORS.textPrimary} />
        </TouchableOpacity>
        <Text style={styles.headerTitle}>Confirm Booking</Text>
        <View style={{ width: 36 }} />
      </View>

      <ScrollView showsVerticalScrollIndicator={false} contentContainerStyle={{ paddingBottom: 120 }}>

        {/* Route Summary */}
        <View style={styles.summaryCard}>
          <View style={styles.summaryRoute}>
            <View style={styles.dotGreen} />
            <View style={styles.routeLine} />
            <View style={styles.dotRed} />
          </View>
          <View style={styles.summaryRouteText}>
            <Text style={styles.summaryLocation} numberOfLines={2}>{pickupName}</Text>
            <View style={styles.routeMeta}>
              <Ionicons name="navigate-outline" size={11} color={COLORS.textMuted} />
              <Text style={styles.summaryMeta}> {distanceKm.toFixed(1)} km · ~{Math.round(durationMinutes)} min</Text>
            </View>
            <Text style={styles.summaryLocation} numberOfLines={2}>{dropoffName}</Text>
          </View>
          <View style={styles.summaryPrice}>
            <Text style={styles.priceLabel}>Total</Text>
            <Text style={styles.priceAmount}>KES {totalAmount.toLocaleString()}</Text>
            <Text style={styles.vehicleTag}>{selectedVehicle.display_name}</Text>
          </View>
        </View>

        {/* Personal Details */}
        <View style={styles.section}>
          <Text style={styles.sectionTitle}>Your Details</Text>

          <InputField
            icon="person-outline"
            label="Full Name *"
            value={name}
            onChangeText={setName}
            placeholder="John Mwangi"
          />
          <InputField
            icon="call-outline"
            label="Phone Number *"
            value={phone}
            onChangeText={setPhone}
            placeholder="+254 712 345 678"
            keyboardType="phone-pad"
          />
          <InputField
            icon="mail-outline"
            label="Email Address *"
            value={email}
            onChangeText={setEmail}
            placeholder="john@email.com"
            keyboardType="email-address"
            autoCapitalize="none"
          />
          <InputField
            icon="people-outline"
            label="Number of Passengers"
            value={passengers}
            onChangeText={setPassengers}
            keyboardType="number-pad"
            maxLength={2}
          />
          <InputField
            icon="chatbox-ellipses-outline"
            label="Special Instructions (optional)"
            value={instructions}
            onChangeText={setInstructions}
            placeholder="e.g. Call me when you arrive..."
            multiline
            inputStyle={{ height: 80, textAlignVertical: 'top' }}
          />
        </View>

        {/* Payment Method */}
        <View style={styles.section}>
          <Text style={styles.sectionTitle}>Payment Method</Text>
          {PAYMENT_METHODS.map((pm) => (
            <TouchableOpacity
              key={pm.id}
              style={[styles.paymentOption, paymentMethod === pm.id && styles.paymentSelected]}
              onPress={() => setPaymentMethod(pm.id)}
            >
              <View style={[styles.paymentIconBox, { borderColor: paymentMethod === pm.id ? pm.color : COLORS.border }]}>
                <Ionicons name={pm.icon} size={20} color={paymentMethod === pm.id ? pm.color : COLORS.textMuted} />
              </View>
              <View style={{ flex: 1 }}>
                <Text style={styles.paymentLabel}>{pm.label}</Text>
                <Text style={styles.paymentDesc}>{pm.desc}</Text>
              </View>
              <View style={[styles.radio, paymentMethod === pm.id && { borderColor: COLORS.primary }]}>
                {paymentMethod === pm.id && <View style={styles.radioDot} />}
              </View>
            </TouchableOpacity>
          ))}
        </View>
      </ScrollView>

      {/* Footer */}
      <View style={styles.footer}>
        <TouchableOpacity
          style={[styles.confirmBtn, submitting && { opacity: 0.6 }]}
          onPress={handleConfirm}
          disabled={submitting}
        >
          {submitting ? (
            <ActivityIndicator color="#fff" />
          ) : (
            <>
              <Ionicons name="checkmark-circle-outline" size={20} color="#fff" />
              <Text style={styles.confirmBtnText}>CONFIRM · KES {totalAmount.toLocaleString()}</Text>
            </>
          )}
        </TouchableOpacity>
      </View>
    </KeyboardAvoidingView>
  );
}

// Reusable input component
function InputField({ icon, label, inputStyle, ...props }) {
  return (
    <View style={inputStyles.group}>
      <Text style={inputStyles.label}>{label}</Text>
      <View style={inputStyles.row}>
        <Ionicons name={icon} size={16} color={COLORS.textMuted} style={inputStyles.icon} />
        <TextInput
          style={[inputStyles.input, inputStyle]}
          placeholderTextColor={COLORS.textMuted}
          {...props}
        />
      </View>
    </View>
  );
}

const inputStyles = StyleSheet.create({
  group: { marginBottom: 12 },
  label: { fontSize: SIZES.sm, color: COLORS.textMuted, marginBottom: 6, fontWeight: '500' },
  row: {
    flexDirection: 'row', alignItems: 'center',
    backgroundColor: COLORS.surface, borderRadius: SIZES.radius,
    borderWidth: 1, borderColor: COLORS.border, paddingHorizontal: 12,
  },
  icon: { marginRight: 8 },
  input: { flex: 1, fontSize: SIZES.md, color: COLORS.textPrimary, paddingVertical: 12 },
});

const styles = StyleSheet.create({
  header: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between',
    paddingTop: 54, paddingBottom: 12, paddingHorizontal: SIZES.padding,
    backgroundColor: COLORS.surface, borderBottomWidth: 1, borderBottomColor: COLORS.border,
  },
  backBtn: { width: 36, height: 36, alignItems: 'center', justifyContent: 'center' },
  headerTitle: { fontSize: SIZES.base, fontWeight: '700', color: COLORS.textPrimary },

  summaryCard: {
    flexDirection: 'row', margin: SIZES.padding, backgroundColor: COLORS.surface,
    borderRadius: SIZES.radius, padding: 16, borderWidth: 1, borderColor: COLORS.border,
    ...SHADOWS.small, gap: 12,
  },
  summaryRoute: { width: 12, alignItems: 'center', paddingTop: 4 },
  dotGreen: { width: 10, height: 10, borderRadius: 5, backgroundColor: COLORS.success },
  routeLine: { flex: 1, width: 1.5, backgroundColor: COLORS.border, marginVertical: 4 },
  dotRed: { width: 10, height: 10, borderRadius: 5, backgroundColor: COLORS.danger },
  summaryRouteText: { flex: 1, justifyContent: 'space-between' },
  summaryLocation: { fontSize: SIZES.sm, color: COLORS.textPrimary, fontWeight: '500' },
  routeMeta: { flexDirection: 'row', alignItems: 'center', marginVertical: 6 },
  summaryMeta: { fontSize: SIZES.xs, color: COLORS.textMuted },
  summaryPrice: { alignItems: 'flex-end', justifyContent: 'center' },
  priceLabel: { fontSize: SIZES.xs, color: COLORS.textMuted },
  priceAmount: { fontSize: SIZES.lg, fontWeight: '800', color: COLORS.primary },
  vehicleTag: { fontSize: SIZES.xs, color: COLORS.textSecondary, marginTop: 4 },

  section: { paddingHorizontal: SIZES.padding, marginBottom: 24 },
  sectionTitle: { fontSize: SIZES.base, fontWeight: '700', color: COLORS.textPrimary, marginBottom: 14 },

  paymentOption: {
    flexDirection: 'row', alignItems: 'center', gap: 12,
    backgroundColor: COLORS.surface, borderRadius: SIZES.radius,
    borderWidth: 1.5, borderColor: COLORS.border, padding: 14, marginBottom: 10,
  },
  paymentSelected: { borderColor: COLORS.primary, backgroundColor: 'rgba(21,112,239,0.05)' },
  paymentIconBox: {
    width: 40, height: 40, borderRadius: 10, borderWidth: 1,
    alignItems: 'center', justifyContent: 'center', backgroundColor: COLORS.surfaceElevated,
  },
  paymentLabel: { fontSize: SIZES.md, fontWeight: '600', color: COLORS.textPrimary },
  paymentDesc: { fontSize: SIZES.sm, color: COLORS.textMuted, marginTop: 2 },
  radio: {
    width: 20, height: 20, borderRadius: 10,
    borderWidth: 2, borderColor: COLORS.border, alignItems: 'center', justifyContent: 'center',
  },
  radioDot: { width: 10, height: 10, borderRadius: 5, backgroundColor: COLORS.primary },

  footer: {
    position: 'absolute', bottom: 0, left: 0, right: 0,
    padding: SIZES.padding, paddingBottom: 36,
    backgroundColor: COLORS.surface, borderTopWidth: 1, borderTopColor: COLORS.border,
  },
  confirmBtn: {
    backgroundColor: COLORS.primary, borderRadius: SIZES.radiusFull,
    paddingVertical: 16, alignItems: 'center', flexDirection: 'row',
    justifyContent: 'center', gap: 10, ...SHADOWS.medium,
  },
  confirmBtnText: { color: '#fff', fontWeight: '700', fontSize: SIZES.md, letterSpacing: 0.4 },
});
