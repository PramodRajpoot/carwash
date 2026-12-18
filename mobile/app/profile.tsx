import React, { useEffect, useState } from 'react';
import {
  View,
  Text,
  StyleSheet,
  ScrollView,
  TouchableOpacity,
  Image,
  ActivityIndicator,
  SafeAreaView,
  TextInput,
  KeyboardAvoidingView,
  Platform,
  Modal,
} from 'react-native';
import { useRouter, useLocalSearchParams } from 'expo-router';
import { Ionicons } from '@expo/vector-icons';
import AsyncStorage from '@react-native-async-storage/async-storage';
import axios from 'axios';
import * as ImagePicker from 'expo-image-picker';
import { API_BASE } from '../constants/api';
import { getAvatarUri } from '../utils/avatar';
import { safeHapticLight } from '../utils/haptics';
import { showSweetAlert } from '../utils/sweetAlert';
import DashboardHeader from '../components/DashboardHeader';
import { useAppTheme } from '../utils/themeManager';
import AppFooter, { FooterTab } from '../components/AppFooter';

export default function ProfileScreen() {
  const router = useRouter();
  const params = useLocalSearchParams<{ action?: string }>();
  const { isDark, toggleTheme } = useAppTheme();
  const [loading, setLoading] = useState(true);
  const [savingProfile, setSavingProfile] = useState(false);
  const [updatingPassword, setUpdatingPassword] = useState(false);
  const [token, setToken] = useState<string | null>(null);
  const [user, setUser] = useState<any>(null);
  const [showCurrentPassword, setShowCurrentPassword] = useState(false);
  const [showNewPassword, setShowNewPassword] = useState(false);
  const [showConfirmPassword, setShowConfirmPassword] = useState(false);
  const [uploadingAvatar, setUploadingAvatar] = useState(false);
  const [activeProfileTab, setActiveProfileTab] = useState<'profile' | 'security'>('profile');
  const [activeFooterTab, setActiveFooterTab] = useState<FooterTab>('profile');
  const [deletionRequest, setDeletionRequest] = useState<any>(null);
  const [deletionModalVisible, setDeletionModalVisible] = useState(false);
  const [deletionReason, setDeletionReason] = useState('');
  const [deletionConfirmed, setDeletionConfirmed] = useState(false);
  const [submittingDeletion, setSubmittingDeletion] = useState(false);

  const [profileForm, setProfileForm] = useState({
    name: '',
    email: '',
    phone: '',
    address: '',
  });

  const [passwordForm, setPasswordForm] = useState({
    current_password: '',
    password: '',
    password_confirmation: '',
  });

  useEffect(() => {
    const bootstrap = async () => {
      try {
        const storedToken = await AsyncStorage.getItem('userToken');
        const storedUser = await AsyncStorage.getItem('userData');

        if (!storedToken) {
          router.replace('/login');
          return;
        }

        setToken(storedToken);

        if (storedUser) {
          const parsedUser = JSON.parse(storedUser);
          setUser(parsedUser);
          setProfileForm({
            name: parsedUser.name || '',
            email: parsedUser.email || '',
            phone: parsedUser.phone || '',
            address: parsedUser.address || '',
          });
        }

        const response = await axios.get(`${API_BASE}/api/auth/me`, {
          headers: {
            Authorization: `Bearer ${storedToken}`,
            'Bypass-Tunnel-Reminder': 'true',
            'ngrok-skip-browser-warning': 'true',
          },
        });

        const meUser = response.data || {};
        setUser(meUser);
        setProfileForm({
          name: meUser.name || '',
          email: meUser.email || '',
          phone: meUser.phone || '',
          address: meUser.address || '',
        });
        await AsyncStorage.setItem('userData', JSON.stringify(meUser));

        try {
          const delResp = await axios.get(`${API_BASE}/api/auth/deletion-request`, {
            headers: {
              Authorization: `Bearer ${storedToken}`,
              'Bypass-Tunnel-Reminder': 'true',
              'ngrok-skip-browser-warning': 'true',
            },
          });
          const reqData = delResp.data?.request || null;
          setDeletionRequest(reqData);
          if (params?.action === 'delete' && (!reqData || (reqData.status !== 'pending' && reqData.status !== 'in_review'))) {
            setDeletionModalVisible(true);
          }
        } catch {
          if (params?.action === 'delete') {
            setDeletionModalVisible(true);
          }
        }
      } catch (error) {
        console.error('Profile fetch error:', error);
        showSweetAlert('Unable to load profile', 'Please try again later.', 'error');
      } finally {
        setLoading(false);
      }
    };

    bootstrap();
  }, [router, params?.action]);

  const userName = user?.name || 'Customer';
  const userEmail = user?.email || 'customer@example.com';
  const avatarUri = getAvatarUri(user);
  const [imageError, setImageError] = useState(false);
  const [prevAvatarUri, setPrevAvatarUri] = useState(avatarUri);

  if (prevAvatarUri !== avatarUri) {
    setPrevAvatarUri(avatarUri);
    setImageError(false);
  }
  const initials = userName.charAt(0).toUpperCase() || 'U';

  const updateProfile = async () => {
    safeHapticLight();
    if (!profileForm.name.trim() || !profileForm.email.trim()) {
      showSweetAlert('Required fields missing', 'Full Name and Email are required.', 'warning');
      return;
    }

    setSavingProfile(true);

    try {
      const response = await axios.put(
        `${API_BASE}/api/auth/profile`,
        profileForm,
        {
          headers: {
            Authorization: `Bearer ${token}`,
            'Bypass-Tunnel-Reminder': 'true',
            'ngrok-skip-browser-warning': 'true',
          },
        }
      );

      const updatedUser = response.data?.user || { ...user, ...profileForm };
      setUser(updatedUser);
      await AsyncStorage.setItem('userData', JSON.stringify(updatedUser));
      showSweetAlert('Profile updated', response.data?.message || 'Your profile was updated successfully.', 'success');
    } catch (error: any) {
      const message = error.response?.data?.errors
        ? Object.values(error.response.data.errors).flat().join(' ')
        : error.response?.data?.message || 'Unable to update profile.';
      showSweetAlert('Update failed', message, 'error');
    } finally {
      setSavingProfile(false);
    }
  };

  const updatePassword = async () => {
    safeHapticLight();
    if (!passwordForm.current_password || !passwordForm.password || !passwordForm.password_confirmation) {
      showSweetAlert('All fields required', 'Please fill the current, new and confirm password fields.', 'warning');
      return;
    }

    if (passwordForm.password.length < 6) {
      showSweetAlert('Password too short', 'New password must be at least 6 characters.', 'warning');
      return;
    }

    if (passwordForm.password !== passwordForm.password_confirmation) {
      showSweetAlert('Passwords do not match', 'New password and confirm password should be same.', 'warning');
      return;
    }

    setUpdatingPassword(true);

    try {
      const response = await axios.put(
        `${API_BASE}/api/auth/password`,
        passwordForm,
        {
          headers: {
            Authorization: `Bearer ${token}`,
            'Bypass-Tunnel-Reminder': 'true',
            'ngrok-skip-browser-warning': 'true',
          },
        }
      );

      setPasswordForm({ current_password: '', password: '', password_confirmation: '' });
      showSweetAlert('Password updated', response.data?.message || 'Your password was changed successfully.', 'success');
    } catch (error: any) {
      const message = error.response?.data?.errors
        ? Object.values(error.response.data.errors).flat().join(' ')
        : error.response?.data?.message || 'Unable to update password.';
      showSweetAlert('Password update failed', message, 'error');
    } finally {
      setUpdatingPassword(false);
    }
  };

  const handleFooterTabPress = (tab: FooterTab) => {
    setActiveFooterTab(tab);

    if (tab === 'home') {
      router.push('/');
    } else if (tab === 'bookings' || tab === 'book') {
      router.push('/bookings');
    } else if (tab === 'refer') {
      router.push('/refer-and-earn');
    } else if (tab === 'wallet') {
      router.push('/e-points');
    } else if (tab === 'profile' || tab === 'garage') {
      // already on profile
    } else if (tab === 'support') {
      router.push('/support');
    }
  };

  const handleAvatarPick = async () => {
    safeHapticLight();
    try {
      const permission = await ImagePicker.requestMediaLibraryPermissionsAsync();
      if (!permission.granted) {
        showSweetAlert('Permission required', 'Please allow access to photos to upload your profile image.', 'warning');
        return;
      }

      const result = await ImagePicker.launchImageLibraryAsync({
        mediaTypes: ['images'],
        allowsEditing: true,
        quality: 0.85,
      });

      if (result.canceled || !result.assets?.[0]) {
        return;
      }

      const asset = result.assets[0];
      if (!token) {
        showSweetAlert('Session expired', 'Please log in again.', 'warning');
        router.replace('/login');
        return;
      }

      setUploadingAvatar(true);
      const formData = new FormData();
      formData.append('avatar', {
        uri: asset.uri,
        name: asset.fileName || `profile-${Date.now()}.jpg`,
        type: asset.mimeType || 'image/jpeg',
      } as any);

      const response = await axios.post(`${API_BASE}/api/auth/avatar`, formData, {
        headers: {
          Authorization: `Bearer ${token}`,
          'Content-Type': 'multipart/form-data',
          'ngrok-skip-browser-warning': 'true',
          'Bypass-Tunnel-Reminder': 'true',
        },
      });

      const updatedUser = response.data?.user || { ...user, avatar: response.data?.avatar };
      setUser(updatedUser);
      await AsyncStorage.setItem('userData', JSON.stringify(updatedUser));
      showSweetAlert('Success', response.data?.message || 'Profile photo updated successfully.', 'success');
    } catch (error: any) {
      const message = error.response?.data?.errors
        ? Object.values(error.response.data.errors).flat().join(' ')
        : error.response?.data?.message || 'Unable to upload profile image.';
      showSweetAlert('Upload failed', message, 'error');
    } finally {
      setUploadingAvatar(false);
    }
  };

  const submitAccountDeletion = async () => {
    safeHapticLight();
    if (!deletionConfirmed) {
      showSweetAlert('Confirmation required', 'Please confirm that you understand account deletion is permanent.', 'warning');
      return;
    }

    if (!token) {
      showSweetAlert('Session expired', 'Please log in again.', 'warning');
      router.replace('/login');
      return;
    }

    setSubmittingDeletion(true);
    try {
      const response = await axios.post(
        `${API_BASE}/api/auth/deletion-request`,
        {
          reason: deletionReason.trim() || null,
          confirm_deletion: true,
          source: 'mobile_app',
        },
        {
          headers: {
            Authorization: `Bearer ${token}`,
            'Bypass-Tunnel-Reminder': 'true',
            'ngrok-skip-browser-warning': 'true',
          },
        }
      );

      setDeletionRequest(response.data?.request || null);
      setDeletionModalVisible(false);
      setDeletionReason('');
      setDeletionConfirmed(false);
      showSweetAlert(
        'Request Submitted',
        response.data?.message || 'Your account deletion request has been submitted for verification.',
        'success'
      );
    } catch (error: any) {
      const message = error.response?.data?.errors
        ? Object.values(error.response.data.errors).flat().join(' ')
        : error.response?.data?.message || 'Unable to submit deletion request.';
      showSweetAlert('Request failed', message, 'error');
    } finally {
      setSubmittingDeletion(false);
    }
  };

  const cancelAccountDeletion = () => {
    safeHapticLight();
    showSweetAlert(
      'Cancel Deletion Request?',
      'Do you want to withdraw your pending account deletion request and keep your account active?',
      'warning',
      async () => {
        if (!token) return;
        setSubmittingDeletion(true);
        try {
          const response = await axios.delete(`${API_BASE}/api/auth/deletion-request`, {
            headers: {
              Authorization: `Bearer ${token}`,
              'Bypass-Tunnel-Reminder': 'true',
              'ngrok-skip-browser-warning': 'true',
            },
          });
          setDeletionRequest(response.data?.request || null);
          showSweetAlert('Request Cancelled', response.data?.message || 'Your deletion request was cancelled.', 'success');
        } catch (error: any) {
          const message = error.response?.data?.message || 'Unable to cancel deletion request.';
          showSweetAlert('Cancel failed', message, 'error');
        } finally {
          setSubmittingDeletion(false);
        }
      },
      {
        showCancel: true,
        confirmText: 'Yes, Keep Account',
        cancelText: 'Close',
      }
    );
  };

  if (loading) {
    return (
      <SafeAreaView style={styles.centeredContainer}>
        <ActivityIndicator size="large" color="#0ea5e9" />
        <Text style={styles.loadingText}>Loading profile...</Text>
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={[styles.safeArea, isDark && styles.darkSafeArea]}>
      <DashboardHeader
        user={user}
        title="Profile"
        showLocation={false}
        isDark={isDark}
        onToggleTheme={toggleTheme}
        onNotificationPress={() => router.push('/notifications')}
      />

      <KeyboardAvoidingView
        style={{ flex: 1 }}
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        <ScrollView showsVerticalScrollIndicator={false} contentContainerStyle={styles.container}>
          <View style={styles.heroCard}>
            <View style={styles.heroGlow} />
            <View style={styles.profileHeader}>
              <TouchableOpacity
                activeOpacity={0.85}
                style={styles.avatarWrap}
                onPress={handleAvatarPick}
                disabled={uploadingAvatar}
              >
                {avatarUri && !imageError ? (
                  <Image
                    source={{ uri: avatarUri }}
                    style={styles.avatar}
                    onError={() => setImageError(true)}
                  />
                ) : (
                  <View style={styles.avatarPlaceholder}>
                    <Text style={styles.avatarText}>{initials}</Text>
                  </View>
                )}

                <View style={styles.avatarEditButton}>
                  {uploadingAvatar ? (
                    <ActivityIndicator size="small" color="#ffffff" />
                  ) : (
                    <Ionicons name="camera" size={16} color="#ffffff" />
                  )}
                </View>
              </TouchableOpacity>

              <View style={styles.profileInfo}>
                <Text style={styles.nameText}>{userName}</Text>
                <Text style={styles.emailText}>{userEmail}</Text>
                <View style={styles.badgeRow}>
                  <Ionicons name="shield-checkmark" size={12} color="#0369a1" />
                  <Text style={styles.badgeText}>VERIFIED CUSTOMER</Text>
                </View>
              </View>
            </View>
          </View>

          <View style={styles.sectionsWrap}>
            <View style={styles.tabBar}>
              <TouchableOpacity
                activeOpacity={0.8}
                style={[styles.tabButton, activeProfileTab === 'profile' && styles.activeTabButton]}
                onPress={() => setActiveProfileTab('profile')}
              >
                <Text style={[styles.tabButtonText, activeProfileTab === 'profile' && styles.activeTabButtonText]}>
                  Profile Information
                </Text>
              </TouchableOpacity>

              <TouchableOpacity
                activeOpacity={0.8}
                style={[styles.tabButton, activeProfileTab === 'security' && styles.activeTabButton]}
                onPress={() => setActiveProfileTab('security')}
              >
                <Text style={[styles.tabButtonText, activeProfileTab === 'security' && styles.activeTabButtonText]}>
                  Security
                </Text>
              </TouchableOpacity>
            </View>

            {activeProfileTab === 'profile' ? (
              <View style={[styles.card, isDark && styles.darkCard]}>
                <View style={styles.cardHeader}>
                  <View style={[styles.cardIcon, { backgroundColor: '#e0f2fe' }]}>
                    <Ionicons name="person-outline" size={20} color="#0284c7" />
                  </View>
                  <View style={styles.cardTitleWrap}>
                    <Text style={[styles.cardTitle, isDark && styles.darkCardTitle]}>Personal Information</Text>
                    <Text style={[styles.cardSubtitle, isDark && styles.darkCardSubtitle]}>Update your name, email and phone number</Text>
                  </View>
                </View>

                <View style={styles.formGroup}>
                  <Text style={[styles.label, isDark && styles.darkLabel]}>Full Name *</Text>
                  <TextInput
                    value={profileForm.name}
                    onChangeText={(text) => setProfileForm({ ...profileForm, name: text })}
                    style={[styles.input, isDark && styles.darkInput]}
                    placeholder="Full Name"
                    placeholderTextColor="#94a3b8"
                  />
                </View>

                <View style={styles.twoColumn}>
                  <View style={styles.formGroupFlex}>
                    <Text style={[styles.label, isDark && styles.darkLabel]}>Email Address *</Text>
                    <TextInput
                      value={profileForm.email}
                      onChangeText={(text) => setProfileForm({ ...profileForm, email: text })}
                      style={[styles.input, isDark && styles.darkInput]}
                      placeholder="Email Address"
                      keyboardType="email-address"
                      autoCapitalize="none"
                      placeholderTextColor="#94a3b8"
                    />
                  </View>

                  <View style={styles.formGroupFlex}>
                    <Text style={[styles.label, isDark && styles.darkLabel]}>Mobile Number</Text>
                    <TextInput
                      value={profileForm.phone}
                      onChangeText={(text) => setProfileForm({ ...profileForm, phone: text.replace(/[^0-9]/g, '') })}
                      style={[styles.input, isDark && styles.darkInput]}
                      placeholder="Mobile Number"
                      keyboardType="numeric"
                      maxLength={10}
                      placeholderTextColor="#94a3b8"
                    />
                  </View>
                </View>

                <View style={styles.formGroup}>
                  <Text style={[styles.label, isDark && styles.darkLabel]}>Default Doorstep Service Address</Text>
                  <TextInput
                    value={profileForm.address}
                    onChangeText={(text) => setProfileForm({ ...profileForm, address: text })}
                    style={[styles.input, styles.textArea, isDark && styles.darkInput]}
                    placeholder="Flat/House No., Building, Street, Landmark, Area, City, Pincode"
                    multiline
                    numberOfLines={4}
                    placeholderTextColor="#94a3b8"
                  />
                  <Text style={[styles.helperText, isDark && styles.darkHelperText]}>
                    This address will be automatically suggested when you book a car wash slot.
                  </Text>
                </View>

                <TouchableOpacity style={styles.primaryButton} onPress={updateProfile} disabled={savingProfile}>
                  <Text style={styles.primaryButtonText}>{savingProfile ? 'Saving...' : 'Save Changes'}</Text>
                </TouchableOpacity>
              </View>
            ) : (
              <View style={[styles.card, isDark && styles.darkCard]}>
                <View style={styles.cardHeader}>
                  <View style={[styles.cardIcon, { backgroundColor: '#dcfce7' }]}>
                    <Ionicons name="lock-closed-outline" size={20} color="#16a34a" />
                  </View>
                  <View style={styles.cardTitleWrap}>
                    <Text style={[styles.cardTitle, isDark && styles.darkCardTitle]}>Security</Text>
                    <Text style={[styles.cardSubtitle, isDark && styles.darkCardSubtitle]}>Change your account password</Text>
                  </View>
                </View>

                <View style={styles.twoColumn}>
                  <View style={styles.formGroupFlex}>
                    <Text style={[styles.label, isDark && styles.darkLabel]}>Current Password *</Text>
                    <View style={[styles.passwordField, isDark && styles.darkPasswordField]}>
                      <TextInput
                        value={passwordForm.current_password}
                        onChangeText={(text) => setPasswordForm({ ...passwordForm, current_password: text })}
                        style={[styles.passwordInput, isDark && styles.darkPasswordInput]}
                        secureTextEntry={!showCurrentPassword}
                        placeholder="Enter current password"
                        placeholderTextColor="#94a3b8"
                      />
                      <TouchableOpacity onPress={() => setShowCurrentPassword((prev) => !prev)}>
                        <Ionicons
                          name={showCurrentPassword ? 'eye-off-outline' : 'eye-outline'}
                          size={18}
                          color="#64748b"
                        />
                      </TouchableOpacity>
                    </View>
                  </View>
                </View>

                <View style={styles.twoColumn}>
                  <View style={styles.formGroupFlex}>
                    <Text style={[styles.label, isDark && styles.darkLabel]}>New Password *</Text>
                    <View style={[styles.passwordField, isDark && styles.darkPasswordField]}>
                      <TextInput
                        value={passwordForm.password}
                        onChangeText={(text) => setPasswordForm({ ...passwordForm, password: text })}
                        style={[styles.passwordInput, isDark && styles.darkPasswordInput]}
                        secureTextEntry={!showNewPassword}
                        placeholder="Min 6 characters"
                        placeholderTextColor="#94a3b8"
                      />
                      <TouchableOpacity onPress={() => setShowNewPassword((prev) => !prev)}>
                        <Ionicons
                          name={showNewPassword ? 'eye-off-outline' : 'eye-outline'}
                          size={18}
                          color="#64748b"
                        />
                      </TouchableOpacity>
                    </View>
                  </View>

                  <View style={styles.formGroupFlex}>
                    <Text style={[styles.label, isDark && styles.darkLabel]}>Confirm Password *</Text>
                    <View style={[styles.passwordField, isDark && styles.darkPasswordField]}>
                      <TextInput
                        value={passwordForm.password_confirmation}
                        onChangeText={(text) =>
                          setPasswordForm({ ...passwordForm, password_confirmation: text })
                        }
                        style={[styles.passwordInput, isDark && styles.darkPasswordInput]}
                        secureTextEntry={!showConfirmPassword}
                        placeholder="Re-enter new password"
                        placeholderTextColor="#94a3b8"
                      />
                      <TouchableOpacity onPress={() => setShowConfirmPassword((prev) => !prev)}>
                        <Ionicons
                          name={showConfirmPassword ? 'eye-off-outline' : 'eye-outline'}
                          size={18}
                          color="#64748b"
                        />
                      </TouchableOpacity>
                    </View>
                  </View>
                </View>

                <TouchableOpacity style={styles.secondaryButton} onPress={updatePassword} disabled={updatingPassword}>
                  <Text style={styles.secondaryButtonText}>{updatingPassword ? 'Updating...' : 'Update Password'}</Text>
                </TouchableOpacity>
              </View>
            )}

            {/* Account & Data Deletion (Google Play Requirement) */}
            <View style={[styles.card, styles.dangerCard, isDark && styles.darkDangerCard]}>
              <View style={styles.cardHeader}>
                <View style={[styles.cardIcon, { backgroundColor: '#fee2e2' }]}>
                  <Ionicons name="trash-outline" size={20} color="#dc2626" />
                </View>
                <View style={styles.cardTitleWrap}>
                  <Text style={[styles.cardTitle, isDark && styles.darkCardTitle]}>Account &amp; Data Deletion</Text>
                  <Text style={[styles.cardSubtitle, isDark && styles.darkCardSubtitle]}>
                    Request permanent deletion of your Cleanatdoorstep account
                  </Text>
                </View>
              </View>

              {deletionRequest && (deletionRequest.status === 'pending' || deletionRequest.status === 'in_review') ? (
                <View style={[styles.deletionStatusBox, isDark && styles.darkDeletionStatusBox]}>
                  <View style={styles.deletionStatusHeader}>
                    <Text style={[styles.deletionStatusTitle, isDark && { color: '#fbbf24' }]}>
                      {deletionRequest.status === 'in_review' ? 'Deletion In Review' : 'Deletion Request Pending'}
                    </Text>
                    <View style={styles.deletionRefBadge}>
                      <Text style={styles.deletionRefText}>{deletionRequest.reference_code}</Text>
                    </View>
                  </View>
                  <Text style={[styles.helperText, isDark && styles.darkHelperText, { marginTop: 6, marginBottom: 12 }]}>
                    Our team is verifying your request and will delete your account and personal data within 7 business days.
                  </Text>
                  {deletionRequest.status === 'pending' && (
                    <TouchableOpacity
                      style={[styles.cancelDeletionButton, isDark && styles.darkCancelDeletionButton]}
                      onPress={cancelAccountDeletion}
                      disabled={submittingDeletion}
                    >
                      <Text style={[styles.cancelDeletionButtonText, isDark && { color: '#f8fafc' }]}>
                        {submittingDeletion ? 'Cancelling...' : 'Cancel Deletion Request'}
                      </Text>
                    </TouchableOpacity>
                  )}
                </View>
              ) : (
                <View>
                  <Text style={[styles.helperText, isDark && styles.darkHelperText, { marginTop: 0, marginBottom: 14 }]}>
                    Permanently delete your Cleanatdoorstep profile, saved vehicles, wishlist, and E-Points wallet. Tax/payment invoice references may be retained up to 7 years for legal compliance.
                  </Text>
                  <TouchableOpacity
                    style={styles.dangerButton}
                    onPress={() => {
                      safeHapticLight();
                      setDeletionReason('');
                      setDeletionConfirmed(false);
                      setDeletionModalVisible(true);
                    }}
                  >
                    <Ionicons name="trash-outline" size={18} color="#ffffff" />
                    <Text style={styles.dangerButtonText}>Request Account Deletion</Text>
                  </TouchableOpacity>
                </View>
              )}
            </View>
          </View>
        </ScrollView>
      </KeyboardAvoidingView>

      <Modal
        visible={deletionModalVisible}
        transparent
        animationType="fade"
        onRequestClose={() => setDeletionModalVisible(false)}
      >
        <View style={styles.modalBackdrop}>
          <View style={[styles.modalCard, isDark && styles.darkModalCard]}>
            <View style={styles.modalHeaderRow}>
              <Text style={[styles.modalTitle, isDark && styles.darkCardTitle]}>Delete Cleanatdoorstep Account</Text>
              <TouchableOpacity onPress={() => setDeletionModalVisible(false)} hitSlop={8}>
                <Ionicons name="close" size={22} color={isDark ? '#94a3b8' : '#64748b'} />
              </TouchableOpacity>
            </View>

            <Text style={[styles.modalBodyText, isDark && styles.darkHelperText]}>
              Your account ({userEmail}) and associated personal data (profile, saved vehicles, wishlist, E-Points, and bank/UPI details) will be verified and permanently deleted within 7 business days.
            </Text>

            <Text style={[styles.modalBodyText, isDark && styles.darkHelperText, { marginTop: 6 }]}>
              Note: Statutory GST/payment invoice records may be retained in archived form for up to 7 years as required by law.
            </Text>

            <View style={{ marginTop: 12 }}>
              <Text style={[styles.label, isDark && styles.darkLabel]}>Reason for Deletion (Optional)</Text>
              <TextInput
                value={deletionReason}
                onChangeText={setDeletionReason}
                style={[styles.input, styles.textArea, isDark && styles.darkInput, { minHeight: 76 }]}
                placeholder="Tell us why you want to delete your account..."
                placeholderTextColor="#94a3b8"
                multiline
              />
            </View>

            <TouchableOpacity
              activeOpacity={0.8}
              style={[styles.confirmCheckRow, isDark && styles.darkConfirmCheckRow]}
              onPress={() => setDeletionConfirmed((prev) => !prev)}
            >
              <Ionicons
                name={deletionConfirmed ? 'checkbox' : 'square-outline'}
                size={22}
                color={deletionConfirmed ? '#dc2626' : '#64748b'}
              />
              <Text style={[styles.confirmCheckText, isDark && styles.darkHelperText]}>
                I understand that deleting my account is permanent and cannot be undone once processed.
              </Text>
            </TouchableOpacity>

            <View style={styles.modalActionsRow}>
              <TouchableOpacity
                style={[styles.modalCancelBtn, isDark && styles.darkCancelDeletionButton]}
                onPress={() => setDeletionModalVisible(false)}
                disabled={submittingDeletion}
              >
                <Text style={[styles.cancelDeletionButtonText, isDark && { color: '#f8fafc' }]}>Keep Account</Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={[styles.modalConfirmBtn, (!deletionConfirmed || submittingDeletion) && { opacity: 0.6 }]}
                onPress={submitAccountDeletion}
                disabled={submittingDeletion}
              >
                <Text style={styles.dangerButtonText}>
                  {submittingDeletion ? 'Submitting...' : 'Confirm Request'}
                </Text>
              </TouchableOpacity>
            </View>
          </View>
        </View>
      </Modal>

      <AppFooter activeTab={activeFooterTab} isDark={isDark} onTabPress={handleFooterTabPress} />
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safeArea: {
    flex: 1,
    backgroundColor: '#f3f7fb',
  },
  darkSafeArea: {
    backgroundColor: '#090d16',
  },
  centeredContainer: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: '#f3f7fb',
  },
  loadingText: {
    marginTop: 12,
    fontSize: 14,
    color: '#475569',
    fontWeight: '600',
  },
  container: {
    paddingHorizontal: 16,
    paddingTop: 12,
    paddingBottom: 110,
  },
  heroCard: {
    backgroundColor: '#0f172a',
    borderRadius: 26,
    padding: 18,
    marginBottom: 18,
    overflow: 'hidden',
    shadowColor: '#0f172a',
    shadowOpacity: 0.18,
    shadowRadius: 18,
    shadowOffset: { width: 0, height: 10 },
    elevation: 5,
  },
  heroGlow: {
    position: 'absolute',
    right: -30,
    top: -36,
    width: 180,
    height: 180,
    borderRadius: 90,
    backgroundColor: 'rgba(14, 165, 233, 0.18)',
  },
  profileHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    zIndex: 1,
  },
  avatarWrap: {
    marginRight: 14,
    position: 'relative',
  },
  avatar: {
    width: 72,
    height: 72,
    borderRadius: 36,
    borderWidth: 2,
    borderColor: '#dbeafe',
  },
  avatarPlaceholder: {
    width: 72,
    height: 72,
    borderRadius: 36,
    backgroundColor: '#0284c7',
    alignItems: 'center',
    justifyContent: 'center',
    borderWidth: 2,
    borderColor: '#dbeafe',
  },
  avatarText: {
    fontSize: 28,
    fontWeight: '800',
    color: '#ffffff',
  },
  profileInfo: {
    flex: 1,
  },
  nameText: {
    fontSize: 24,
    fontWeight: '800',
    color: '#ffffff',
    letterSpacing: -0.5,
  },
  emailText: {
    fontSize: 13,
    color: '#cbd5e1',
    marginTop: 4,
  },
  badgeRow: {
    flexDirection: 'row',
    alignItems: 'center',
    alignSelf: 'flex-start',
    backgroundColor: '#e0f2fe',
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 999,
    marginTop: 12,
    gap: 6,
  },
  badgeText: {
    fontSize: 9,
    color: '#0369a1',
    fontWeight: '800',
    letterSpacing: 0.6,
  },
  sectionsWrap: {
    gap: 18,
  },
  tabBar: {
    flexDirection: 'row',
    backgroundColor: '#e2e8f0',
    borderRadius: 14,
    padding: 4,
    marginBottom: 12,
    alignSelf: 'center',
    width: '88%',
  },
  tabButton: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    paddingVertical: 7,
    paddingHorizontal: 8,
    borderRadius: 10,
    minHeight: 34,
  },
  activeTabButton: {
    backgroundColor: '#ffffff',
    shadowColor: '#0f172a',
    shadowOpacity: 0.08,
    shadowRadius: 8,
    shadowOffset: { width: 0, height: 2 },
    elevation: 2,
  },
  tabButtonText: {
    fontSize: 11,
    fontWeight: '700',
    color: '#475569',
    textAlign: 'center',
  },
  activeTabButtonText: {
    color: '#0284c7',
    fontWeight: '800',
  },
  card: {
    backgroundColor: '#ffffff',
    borderRadius: 22,
    paddingHorizontal: 16,
    paddingVertical: 18,
    shadowColor: '#0f172a',
    shadowOpacity: 0.06,
    shadowRadius: 12,
    shadowOffset: { width: 0, height: 6 },
    elevation: 2,
  },
  darkCard: {
    backgroundColor: '#111827',
    borderWidth: 1,
    borderColor: '#1f2937',
    shadowColor: '#000000',
    shadowOpacity: 0.25,
    shadowRadius: 12,
    shadowOffset: { width: 0, height: 8 },
    elevation: 4,
  },
  cardHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 16,
  },
  cardIcon: {
    width: 40,
    height: 40,
    borderRadius: 12,
    alignItems: 'center',
    justifyContent: 'center',
    marginRight: 12,
  },
  cardTitleWrap: {
    flex: 1,
  },
  cardTitle: {
    fontSize: 18,
    fontWeight: '800',
    color: '#0f172a',
  },
  darkCardTitle: {
    color: '#f8fafc',
  },
  cardSubtitle: {
    fontSize: 12,
    color: '#64748b',
    marginTop: 2,
  },
  darkCardSubtitle: {
    color: '#cbd5e1',
  },
  formGroup: {
    marginBottom: 14,
  },
  formGroupFlex: {
    flex: 1,
    marginBottom: 14,
  },
  label: {
    fontSize: 12,
    color: '#475569',
    marginBottom: 8,
    fontWeight: '700',
  },
  darkLabel: {
    color: '#cbd5e1',
  },
  input: {
    backgroundColor: '#f8fafc',
    borderWidth: 1,
    borderColor: '#dfe7f1',
    borderRadius: 12,
    paddingHorizontal: 12,
    paddingVertical: 12,
    fontSize: 15,
    color: '#0f172a',
  },
  darkInput: {
    backgroundColor: '#0f172a',
    borderColor: '#334155',
    color: '#f8fafc',
  },
  textArea: {
    minHeight: 92,
    textAlignVertical: 'top',
  },
  helperText: {
    fontSize: 11,
    color: '#64748b',
    marginTop: 8,
    lineHeight: 16,
  },
  darkHelperText: {
    color: '#cbd5e1',
  },
  twoColumn: {
    flexDirection: 'row',
    gap: 12,
  },
  passwordField: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#f8fafc',
    borderWidth: 1,
    borderColor: '#dfe7f1',
    borderRadius: 12,
    paddingHorizontal: 12,
  },
  darkPasswordField: {
    backgroundColor: '#0f172a',
    borderColor: '#334155',
  },
  passwordInput: {
    flex: 1,
    paddingVertical: 12,
    fontSize: 15,
    color: '#0f172a',
  },
  darkPasswordInput: {
    color: '#f8fafc',
  },
  primaryButton: {
    backgroundColor: '#0284c7',
    borderRadius: 14,
    alignItems: 'center',
    justifyContent: 'center',
    paddingVertical: 14,
    marginTop: 6,
    shadowColor: '#0284c7',
    shadowOpacity: 0.22,
    shadowRadius: 10,
    shadowOffset: { width: 0, height: 6 },
    elevation: 3,
  },
  primaryButtonText: {
    color: '#ffffff',
    fontSize: 16,
    fontWeight: '800',
  },
  secondaryButton: {
    backgroundColor: '#0284c7',
    borderRadius: 14,
    alignItems: 'center',
    justifyContent: 'center',
    paddingVertical: 14,
    marginTop: 8,
    shadowColor: '#0284c7',
    shadowOpacity: 0.18,
    shadowRadius: 10,
    shadowOffset: { width: 0, height: 6 },
    elevation: 3,
  },
  secondaryButtonText: {
    color: '#ffffff',
    fontSize: 16,
    fontWeight: '800',
  },
  editAvatarButton: {
    flexDirection: 'row',
    alignItems: 'center',
    marginTop: 12,
    paddingVertical: 8,
    paddingHorizontal: 12,
    borderRadius: 12,
    backgroundColor: '#ffffff',
    borderWidth: 1,
    borderColor: '#dbeafe',
    shadowColor: '#0f172a',
    shadowOpacity: 0.1,
    shadowRadius: 8,
    shadowOffset: { width: 0, height: 4 },
    elevation: 2,
  },
  avatarEditButton: {
    position: 'absolute',
    right: -4,
    bottom: -2,
    width: 26,
    height: 26,
    borderRadius: 13,
    backgroundColor: '#0ea5e9',
    alignItems: 'center',
    justifyContent: 'center',
    borderWidth: 2,
    borderColor: '#ffffff',
  },
  dangerCard: {
    borderWidth: 1,
    borderColor: '#fecaca',
  },
  darkDangerCard: {
    borderColor: 'rgba(239, 68, 68, 0.35)',
  },
  dangerButton: {
    backgroundColor: '#dc2626',
    borderRadius: 14,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    paddingVertical: 14,
  },
  dangerButtonText: {
    color: '#ffffff',
    fontSize: 15,
    fontWeight: '800',
  },
  deletionStatusBox: {
    backgroundColor: '#fffbeb',
    borderWidth: 1,
    borderColor: '#fde68a',
    borderRadius: 14,
    padding: 14,
  },
  darkDeletionStatusBox: {
    backgroundColor: 'rgba(245, 158, 11, 0.1)',
    borderColor: 'rgba(245, 158, 11, 0.35)',
  },
  deletionStatusHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 8,
    flexWrap: 'wrap',
  },
  deletionStatusTitle: {
    fontSize: 14,
    fontWeight: '800',
    color: '#b45309',
  },
  deletionRefBadge: {
    backgroundColor: 'rgba(245, 158, 11, 0.18)',
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
  },
  deletionRefText: {
    fontSize: 11,
    fontWeight: '800',
    color: '#d97706',
  },
  cancelDeletionButton: {
    borderWidth: 1,
    borderColor: '#cbd5e1',
    borderRadius: 12,
    paddingVertical: 11,
    alignItems: 'center',
    backgroundColor: '#ffffff',
  },
  darkCancelDeletionButton: {
    backgroundColor: '#1e293b',
    borderColor: '#334155',
  },
  cancelDeletionButtonText: {
    fontSize: 14,
    fontWeight: '700',
    color: '#334155',
  },
  modalBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(15, 23, 42, 0.65)',
    justifyContent: 'center',
    alignItems: 'center',
    paddingHorizontal: 18,
  },
  modalCard: {
    width: '100%',
    maxWidth: 440,
    backgroundColor: '#ffffff',
    borderRadius: 22,
    padding: 20,
  },
  darkModalCard: {
    backgroundColor: '#111827',
    borderWidth: 1,
    borderColor: '#1f2937',
  },
  modalHeaderRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 10,
  },
  modalTitle: {
    fontSize: 18,
    fontWeight: '800',
    color: '#0f172a',
    flex: 1,
    paddingRight: 8,
  },
  modalBodyText: {
    fontSize: 13,
    lineHeight: 19,
    color: '#475569',
  },
  confirmCheckRow: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: 10,
    marginTop: 14,
    padding: 12,
    borderRadius: 12,
    backgroundColor: '#fef2f2',
    borderWidth: 1,
    borderColor: '#fecaca',
  },
  darkConfirmCheckRow: {
    backgroundColor: 'rgba(239, 68, 68, 0.1)',
    borderColor: 'rgba(239, 68, 68, 0.35)',
  },
  confirmCheckText: {
    flex: 1,
    fontSize: 12,
    lineHeight: 17,
    color: '#7f1d1d',
  },
  modalActionsRow: {
    flexDirection: 'row',
    gap: 10,
    marginTop: 16,
  },
  modalCancelBtn: {
    flex: 1,
    borderWidth: 1,
    borderColor: '#cbd5e1',
    borderRadius: 12,
    paddingVertical: 13,
    alignItems: 'center',
  },
  modalConfirmBtn: {
    flex: 1,
    backgroundColor: '#dc2626',
    borderRadius: 12,
    paddingVertical: 13,
    alignItems: 'center',
  },
});
