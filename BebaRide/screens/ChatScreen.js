import React, { useState, useEffect, useRef, useCallback } from 'react';
import {
  View, Text, StyleSheet, TouchableOpacity, TextInput,
  FlatList, KeyboardAvoidingView, Platform, StatusBar, Animated,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { COLORS, SIZES, SHADOWS } from '../constants/theme';
import { getPassengerSession } from '../services/api';

const API_BASE = 'http://172.20.10.5:8000/api';
const POLL_INTERVAL = 3000;

const QUICK_REPLIES = [
  "I'm here 📍",
  "On my way!",
  "5 min away",
  "I'm wearing a red jacket",
  "At the main gate",
  "Please hurry 🙏",
];

export default function ChatScreen({ route, navigation }) {
  const { bookingId, driverName, driverPhone } = route.params;

  const [messages, setMessages]     = useState([]);
  const [text, setText]             = useState('');
  const [sending, setSending]       = useState(false);
  const [token, setToken]           = useState(null);
  const [showQuick, setShowQuick]   = useState(true);
  const lastMsgId                   = useRef(0);
  const pollRef                     = useRef(null);
  const flatListRef                 = useRef(null);
  const fadeAnim                    = useRef(new Animated.Value(0)).current;

  useEffect(() => {
    Animated.timing(fadeAnim, { toValue: 1, duration: 400, useNativeDriver: true }).start();
    (async () => {
      const session = await getPassengerSession();
      if (session?.token) {
        setToken(session.token);
        fetchMessages(session.token);
      }
    })();

    return () => clearInterval(pollRef.current);
  }, []);

  // Start polling after token is set
  useEffect(() => {
    if (!token) return;
    pollRef.current = setInterval(() => fetchMessages(token), POLL_INTERVAL);
    return () => clearInterval(pollRef.current);
  }, [token]);

  const fetchMessages = async (tkn) => {
    try {
      const url = `${API_BASE}/chat/get_messages.php?token=${tkn}&sender_type=passenger&booking_id=${bookingId}&after_id=${lastMsgId.current}`;
      const res = await fetch(url);
      const data = await res.json();
      if (data.success && data.messages.length > 0) {
        setMessages(prev => [...prev, ...data.messages]);
        lastMsgId.current = data.messages[data.messages.length - 1].id;
        setTimeout(() => flatListRef.current?.scrollToEnd({ animated: true }), 100);
      }
    } catch {}
  };

  const handleSend = async (overrideText) => {
    const msg = (overrideText || text).trim();
    if (!msg || sending || !token) return;
    setSending(true);
    setText('');
    setShowQuick(false);

    // Optimistic add
    const tempMsg = {
      id: Date.now(),
      sender_type: 'passenger',
      message: msg,
      created_at: new Date().toISOString(),
      pending: true,
    };
    setMessages(prev => [...prev, tempMsg]);
    setTimeout(() => flatListRef.current?.scrollToEnd({ animated: true }), 50);

    try {
      const res = await fetch(`${API_BASE}/chat/send_message.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          token, sender_type: 'passenger',
          booking_id: bookingId, message: msg,
        }),
      });
      const data = await res.json();
      if (data.success) {
        // Replace temp with real
        setMessages(prev =>
          prev.map(m => m.id === tempMsg.id
            ? { ...m, id: data.message_id, pending: false }
            : m
          )
        );
        lastMsgId.current = Math.max(lastMsgId.current, data.message_id);
      }
    } catch {}
    setSending(false);
  };

  const renderMessage = useCallback(({ item }) => {
    const isMe = item.sender_type === 'passenger';
    const time = new Date(item.created_at);
    const timeStr = time.toLocaleTimeString('en-KE', { hour: '2-digit', minute: '2-digit' });

    return (
      <View style={[styles.msgRow, isMe && styles.msgRowMe]}>
        <View style={[styles.bubble, isMe ? styles.bubbleMe : styles.bubbleOther]}>
          <Text style={[styles.msgText, isMe && styles.msgTextMe]}>{item.message}</Text>
          <View style={styles.msgMeta}>
            <Text style={[styles.msgTime, isMe && styles.msgTimeMe]}>{timeStr}</Text>
            {isMe && (
              <Ionicons
                name={item.pending ? 'time-outline' : 'checkmark-done'}
                size={14}
                color={item.pending ? 'rgba(255,255,255,0.4)' : 'rgba(255,255,255,0.6)'}
                style={{ marginLeft: 4 }}
              />
            )}
          </View>
        </View>
      </View>
    );
  }, []);

  return (
    <KeyboardAvoidingView
      style={styles.container}
      behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      keyboardVerticalOffset={0}
    >
      <StatusBar barStyle="light-content" />

      {/* Header */}
      <Animated.View style={[styles.header, { opacity: fadeAnim }]}>
        <TouchableOpacity onPress={() => navigation.goBack()} style={styles.backBtn}>
          <Ionicons name="arrow-back" size={22} color={COLORS.textPrimary} />
        </TouchableOpacity>
        <View style={styles.headerCenter}>
          <View style={styles.avatar}>
            <Ionicons name="car-sport" size={18} color={COLORS.primary} />
          </View>
          <View>
            <Text style={styles.headerName}>{driverName || 'Driver'}</Text>
            <View style={styles.onlineRow}>
              <View style={styles.onlineDot} />
              <Text style={styles.onlineText}>Active ride</Text>
            </View>
          </View>
        </View>
        <TouchableOpacity style={styles.callBtnSmall} onPress={() => {
          if (driverPhone) {
            const { Linking } = require('react-native');
            Linking.openURL(`tel:${driverPhone}`);
          }
        }}>
          <Ionicons name="call" size={18} color={COLORS.primary} />
        </TouchableOpacity>
      </Animated.View>

      {/* Messages */}
      <FlatList
        ref={flatListRef}
        data={messages}
        keyExtractor={item => String(item.id)}
        renderItem={renderMessage}
        contentContainerStyle={styles.messagesList}
        showsVerticalScrollIndicator={false}
        onContentSizeChange={() => flatListRef.current?.scrollToEnd({ animated: false })}
        ListEmptyComponent={
          <View style={styles.emptyState}>
            <Ionicons name="chatbubbles-outline" size={48} color={COLORS.textMuted} />
            <Text style={styles.emptyTitle}>Start chatting</Text>
            <Text style={styles.emptySubtitle}>
              Send a message to your driver.{'\n'}No personal numbers shared.
            </Text>
          </View>
        }
      />

      {/* Quick Replies */}
      {showQuick && messages.length === 0 && (
        <View style={styles.quickReplies}>
          {QUICK_REPLIES.map((qr, i) => (
            <TouchableOpacity
              key={i}
              style={styles.quickChip}
              onPress={() => handleSend(qr)}
            >
              <Text style={styles.quickChipText}>{qr}</Text>
            </TouchableOpacity>
          ))}
        </View>
      )}

      {/* Input Bar */}
      <View style={styles.inputBar}>
        <View style={styles.inputWrap}>
          <TextInput
            style={styles.textInput}
            value={text}
            onChangeText={setText}
            placeholder="Type a message…"
            placeholderTextColor={COLORS.textMuted}
            multiline
            maxLength={500}
          />
        </View>
        <TouchableOpacity
          style={[styles.sendBtn, (!text.trim() || sending) && styles.sendBtnDisabled]}
          onPress={() => handleSend()}
          disabled={!text.trim() || sending}
        >
          <Ionicons name="send" size={18} color="#fff" />
        </TouchableOpacity>
      </View>
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },

  header: {
    flexDirection: 'row', alignItems: 'center',
    paddingTop: 54, paddingBottom: 14, paddingHorizontal: 16,
    backgroundColor: COLORS.surface, borderBottomWidth: 1, borderBottomColor: COLORS.border,
  },
  backBtn: { width: 36, height: 36, alignItems: 'center', justifyContent: 'center' },
  headerCenter: { flex: 1, flexDirection: 'row', alignItems: 'center', gap: 10, marginLeft: 4 },
  avatar: {
    width: 38, height: 38, borderRadius: 19,
    backgroundColor: COLORS.surfaceElevated, alignItems: 'center', justifyContent: 'center',
    borderWidth: 1, borderColor: COLORS.border,
  },
  headerName: { fontSize: SIZES.md, fontWeight: '700', color: COLORS.textPrimary },
  onlineRow: { flexDirection: 'row', alignItems: 'center', gap: 5, marginTop: 2 },
  onlineDot: { width: 7, height: 7, borderRadius: 4, backgroundColor: COLORS.success },
  onlineText: { fontSize: SIZES.xs, color: COLORS.success, fontWeight: '600' },
  callBtnSmall: {
    width: 38, height: 38, borderRadius: 19,
    backgroundColor: COLORS.surfaceElevated, alignItems: 'center', justifyContent: 'center',
    borderWidth: 1, borderColor: COLORS.border,
  },

  messagesList: { padding: 16, paddingBottom: 8, flexGrow: 1, justifyContent: 'flex-end' },

  msgRow: { marginBottom: 8, alignItems: 'flex-start' },
  msgRowMe: { alignItems: 'flex-end' },
  bubble: {
    maxWidth: '78%', borderRadius: 18, paddingHorizontal: 14, paddingVertical: 10,
  },
  bubbleMe: {
    backgroundColor: COLORS.primary, borderBottomRightRadius: 4,
  },
  bubbleOther: {
    backgroundColor: COLORS.surfaceElevated, borderBottomLeftRadius: 4,
    borderWidth: 1, borderColor: COLORS.border,
  },
  msgText: { fontSize: SIZES.md, color: COLORS.textPrimary, lineHeight: 20 },
  msgTextMe: { color: '#fff' },
  msgMeta: { flexDirection: 'row', alignItems: 'center', justifyContent: 'flex-end', marginTop: 4 },
  msgTime: { fontSize: 10, color: COLORS.textMuted },
  msgTimeMe: { color: 'rgba(255,255,255,0.5)' },

  emptyState: { alignItems: 'center', justifyContent: 'center', paddingVertical: 60 },
  emptyTitle: { fontSize: SIZES.lg, fontWeight: '700', color: COLORS.textSecondary, marginTop: 12 },
  emptySubtitle: { fontSize: SIZES.sm, color: COLORS.textMuted, textAlign: 'center', marginTop: 6, lineHeight: 18 },

  quickReplies: {
    flexDirection: 'row', flexWrap: 'wrap', gap: 8,
    paddingHorizontal: 16, paddingBottom: 8,
  },
  quickChip: {
    backgroundColor: COLORS.surfaceElevated, borderRadius: 20,
    paddingHorizontal: 14, paddingVertical: 8,
    borderWidth: 1, borderColor: COLORS.border,
  },
  quickChipText: { fontSize: SIZES.sm, color: COLORS.textSecondary, fontWeight: '500' },

  inputBar: {
    flexDirection: 'row', alignItems: 'flex-end', gap: 10,
    paddingHorizontal: 14, paddingVertical: 10, paddingBottom: Platform.OS === 'ios' ? 34 : 14,
    backgroundColor: COLORS.surface, borderTopWidth: 1, borderTopColor: COLORS.border,
  },
  inputWrap: {
    flex: 1, backgroundColor: COLORS.surfaceElevated, borderRadius: 22,
    borderWidth: 1, borderColor: COLORS.border,
    paddingHorizontal: 16, paddingVertical: Platform.OS === 'ios' ? 10 : 6,
    maxHeight: 100,
  },
  textInput: { fontSize: SIZES.md, color: COLORS.textPrimary, maxHeight: 80 },

  sendBtn: {
    width: 42, height: 42, borderRadius: 21,
    backgroundColor: COLORS.primary, alignItems: 'center', justifyContent: 'center',
    ...SHADOWS.small,
  },
  sendBtnDisabled: { backgroundColor: COLORS.textMuted, opacity: 0.5 },
});
