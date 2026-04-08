import React from 'react';
import {
  View, Text, StyleSheet, TouchableOpacity, StatusBar, Alert, Linking,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { COLORS, SIZES, SHADOWS } from '../constants/theme';
import { clearSession } from '../services/api';

const VEHICLE_TYPE_LABELS = {
  economy: 'Economy',
  compact: 'Compact',
  standard: 'Standard',
  suv: 'SUV',
  luxury: 'Luxury',
  van: 'Van',
  minibus: 'Minibus',
  landcruiser: 'Landcruiser',
};

function ProfileRow({ icon, label, value }) {
  return (
    <View style={styles.row}>
      <View style={styles.rowIcon}>
        <Ionicons name={icon} size={18} color={COLORS.primary} />
      </View>
      <View>
        <Text style={styles.rowLabel}>{label}</Text>
        <Text style={styles.rowValue}>{value || '—'}</Text>
      </View>
    </View>
  );
}

export default function ProfileScreen({ route, navigation }) {
  const { driver } = route.params;

  const handleLogout = () => {
    Alert.alert('Sign Out', 'Are you sure you want to sign out?', [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Sign Out', style: 'destructive',
        onPress: async () => {
          await clearSession();
          navigation.reset({ index: 0, routes: [{ name: 'Login' }] });
        },
      },
    ]);
  };

  const handleSupport = () => {
    Linking.openURL('https://wa.me/254721459378?text=Hello+Bebaride+Support');
  };

  return (
    <View style={styles.container}>
      <StatusBar barStyle="light-content" />

      {/* Header */}
      <View style={styles.header}>
        <TouchableOpacity onPress={() => navigation.goBack()} style={styles.backBtn}>
          <Ionicons name="arrow-back" size={22} color={COLORS.textPrimary} />
        </TouchableOpacity>
        <Text style={styles.headerTitle}>My Profile</Text>
        <View style={{ width: 36 }} />
      </View>

      {/* Avatar */}
      <View style={styles.avatarSection}>
        <View style={styles.avatar}>
          <Ionicons name="person" size={52} color={COLORS.primary} />
        </View>
        <Text style={styles.driverName}>{driver?.name}</Text>
        <View style={styles.vehicleBadge}>
          <Ionicons name="car-sport-outline" size={14} color={COLORS.primary} />
          <Text style={styles.vehicleBadgeText}>
            {VEHICLE_TYPE_LABELS[driver?.vehicle_type] || driver?.vehicle_type} Driver
          </Text>
        </View>
      </View>

      {/* Details Card */}
      <View style={styles.card}>
        <ProfileRow icon="call-outline"       label="Phone Number"  value={driver?.phone} />
        <View style={styles.divider} />
        <ProfileRow icon="mail-outline"       label="Email"         value={driver?.email} />
        <View style={styles.divider} />
        <ProfileRow icon="car-outline"        label="Vehicle Type"  value={VEHICLE_TYPE_LABELS[driver?.vehicle_type] || driver?.vehicle_type} />
        <View style={styles.divider} />
        <ProfileRow icon="document-text-outline" label="Plate Number" value={driver?.vehicle_plate} />
        <View style={styles.divider} />
        <ProfileRow icon="car-sport-outline"  label="Vehicle Model" value={driver?.vehicle_model} />
      </View>

      {/* Actions */}
      <View style={styles.actions}>
        <TouchableOpacity style={styles.supportBtn} onPress={handleSupport}>
          <Ionicons name="logo-whatsapp" size={20} color="#fff" />
          <Text style={styles.supportBtnText}>Contact Support</Text>
        </TouchableOpacity>

        <TouchableOpacity style={styles.logoutBtn} onPress={handleLogout}>
          <Ionicons name="log-out-outline" size={20} color={COLORS.danger} />
          <Text style={styles.logoutBtnText}>Sign Out</Text>
        </TouchableOpacity>
      </View>

      <Text style={styles.version}>Bebaride Driver App · v1.0.0</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },
  header: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between',
    paddingTop: 54, paddingBottom: 12, paddingHorizontal: SIZES.padding,
    backgroundColor: COLORS.surface, borderBottomWidth: 1, borderBottomColor: COLORS.border,
  },
  backBtn: { width: 36, height: 36, alignItems: 'center', justifyContent: 'center' },
  headerTitle: { fontSize: SIZES.base, fontWeight: '700', color: COLORS.textPrimary },

  avatarSection: { alignItems: 'center', paddingVertical: 28 },
  avatar: {
    width: 96, height: 96, borderRadius: 48,
    backgroundColor: COLORS.primaryLight, alignItems: 'center', justifyContent: 'center',
    marginBottom: 14, borderWidth: 2, borderColor: 'rgba(39,174,96,0.3)',
  },
  driverName: { fontSize: SIZES.xxl, fontWeight: '800', color: COLORS.textPrimary, marginBottom: 8 },
  vehicleBadge: {
    flexDirection: 'row', alignItems: 'center', gap: 6,
    backgroundColor: COLORS.primaryLight, borderRadius: 20, paddingHorizontal: 14, paddingVertical: 5,
    borderWidth: 1, borderColor: 'rgba(39,174,96,0.2)',
  },
  vehicleBadgeText: { fontSize: SIZES.sm, color: COLORS.primary, fontWeight: '600' },

  card: {
    backgroundColor: COLORS.surface, marginHorizontal: SIZES.padding,
    borderRadius: SIZES.radius, borderWidth: 1, borderColor: COLORS.border,
    padding: 16, ...SHADOWS.small,
  },
  row: { flexDirection: 'row', alignItems: 'center', gap: 14, paddingVertical: 10 },
  rowIcon: {
    width: 36, height: 36, borderRadius: 10, alignItems: 'center', justifyContent: 'center',
    backgroundColor: COLORS.surfaceElevated,
  },
  rowLabel: { fontSize: SIZES.sm, color: COLORS.textMuted, fontWeight: '500' },
  rowValue: { fontSize: SIZES.md, color: COLORS.textPrimary, fontWeight: '600', marginTop: 2 },
  divider: { height: 1, backgroundColor: COLORS.border, marginLeft: 50 },

  actions: { paddingHorizontal: SIZES.padding, marginTop: 24, gap: 12 },
  supportBtn: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 10,
    backgroundColor: '#25D366', borderRadius: SIZES.radiusFull, paddingVertical: 14, ...SHADOWS.small,
  },
  supportBtnText: { color: '#fff', fontWeight: '700', fontSize: SIZES.base },

  logoutBtn: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 10,
    borderRadius: SIZES.radiusFull, paddingVertical: 14,
    borderWidth: 1.5, borderColor: COLORS.danger,
  },
  logoutBtnText: { color: COLORS.danger, fontWeight: '700', fontSize: SIZES.base },

  version: { textAlign: 'center', color: COLORS.textMuted, fontSize: SIZES.sm, marginTop: 20 },
});
