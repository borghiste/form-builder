// Manages registration form state and submits new-user or invitation-based registrations.
import { create } from 'zustand';
import { useNavigate } from 'react-router-dom';

type RegistrationState = {
  owner_name: string;
  email: string;
  organization_name: string;
  password: string;
  password_confirmation: string;
  accepted_terms: boolean;
  token: string;
  loading: boolean;
  error: string | null;
  errors: Record<string, string[]>;
  success: boolean;
  setField: (
    field: keyof Omit<
      RegistrationState,
      'loading' | 'error' | 'success' | 'setField' | 'register'
    >,
    value: string | boolean,
  ) => void;
  register: (tokenOverride?: string) => Promise<any>;
};

export const useRegistration = create<RegistrationState>((set, get) => ({
  owner_name: '',
  email: '',
  organization_name: '',
  password: '',
  password_confirmation: '',
  accepted_terms: false,
  token: '',
  loading: false,
  error: null,
  errors: {},
  success: false,
  setField: (field, value) => set({ [field]: value }),

  register: async (tokenOverride?: string) => {
    const {
      owner_name,
      email,
      organization_name,
      password,
      password_confirmation,
      accepted_terms,
      token,
    } = get();
    const invitationToken = tokenOverride ?? token;
    const isInviteRegistration = Boolean(invitationToken);

    set({ loading: true, error: null, success: false, errors: {} });

    try {
      const endpoint = isInviteRegistration
        ? `${import.meta.env.VITE_BACKEND_URL}/api/register-invitation`
        : `${import.meta.env.VITE_BACKEND_URL}/api/register`;

      const payload = isInviteRegistration
        ? {
            token: invitationToken,
            name: owner_name,
            
            email,
            password,
            password_confirmation,
            accepted_terms,
          }
        : {
            owner_name,
            email,
            organization_name,
            password,
            password_confirmation,
            accepted_terms,
          };

      const res = await fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });

      const data = await res.json().catch(() => null);

      if (!res.ok) {
        set({
          loading: false,
          errors: data?.errors ?? {},
          error:
            data?.message ??
            (res.status === 429
              ? 'Too many registration attempts. Please try again later.'
              : 'Registration failed. Please try again.'),
        });
        return null;
      }

      const responseData =
        isInviteRegistration && !data?.message
          ? { ...data, message: 'Registration successful.' }
          : data;

      set({
        loading: false,
        success: true,
        error: null,
        errors: {},
      });
      return responseData;
    } catch (e: any) {
      set({
        loading: false,
        success: false,
        error:
          e?.message ??
          'Too many registration attempts. Please try again later.',
      });
      return null;
    }
  },
}));
