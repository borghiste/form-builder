// useRegistrationStore.test.ts
import { renderHook, act } from '@testing-library/react';
import { useRegistration } from '../../stores/useRegistrationStore';
import { describe, it, expect, vi, beforeEach } from 'vitest';
import { render, screen, fireEvent, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

describe('useRegistrationStore', () => {
  beforeEach(() => {
    // reset store
    useRegistration.setState({
      owner_name: '',
      email: '',
      organization_name: '',
      password: '',
      password_confirmation: '',
      accepted_terms: false,
      token: '',
      loading: false,
      error: null,
      success: false,
      errors: {},
    });
  });

  it('updates the right fields', () => {
    const { result } = renderHook(() => useRegistration());

    act(() => {
      result.current.setField('email', 'mario@example.com');
    });

    expect(result.current.email).toBe('mario@example.com');
  });

  it('setField updates accepted_terms as boolean', () => {
    const { result } = renderHook(() => useRegistration());

    act(() => {
      result.current.setField('accepted_terms', true);
    });

    expect(result.current.accepted_terms).toBe(true);
  });

  it('set loading on false when async call succeed', async () => {
    const { result } = renderHook(() => useRegistration());

    // mock fetch
    global.fetch = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        message: 'Organization created successfully',
        organization: { id: 1 },
      }),
    });

    act(() => {
      result.current.setField('email', 'mario@example.com');
      result.current.setField('password', 'password123');
    });

    await act(async () => {
      await result.current.register();
    });

    expect(result.current.loading).toBe(false);
  });

  it('register setta error se la chiamata fallisce', async () => {
    const { result } = renderHook(() => useRegistration());

    global.fetch = vi.fn().mockRejectedValue(new Error('Network error'));

    await act(async () => {
      await result.current.register();
    });

    expect(result.current.error).toBe('Network error');
    expect(result.current.success).toBe(false);
  });

  it('stores field validation errors from a failed registration', async () => {
    const { result } = renderHook(() => useRegistration());

    global.fetch = vi.fn().mockResolvedValue({
      ok: false,
      status: 422,
      json: async () => ({
        message: 'The given data was invalid.',
        errors: {
          email: ['The email has already been taken.'],
          password: ['The password confirmation does not match.'],
        },
      }),
    });

    await act(async () => {
      await result.current.register();
    });

    expect(result.current.error).toBe('The given data was invalid.');
    expect(result.current.errors).toEqual({
      email: ['The email has already been taken.'],
      password: ['The password confirmation does not match.'],
    });
  });

  it('uses the invite token and calls the invitation registration endpoint', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        user: { id: 9, email: 'newmember@example.com', name: 'New Member' },
      }),
    });
    global.fetch = fetchMock as typeof fetch;

    const { result } = renderHook(() => useRegistration());

    act(() => {
      result.current.setField('token', 'invite-token-123');
      result.current.setField('owner_name', 'New Member');
      result.current.setField('email', 'newmember@example.com');
      result.current.setField('password', 'password123');
      result.current.setField('password_confirmation', 'password123');
      result.current.setField('accepted_terms', true);
    });

    await act(async () => {
      await result.current.register('invite-token-123');
    });

    expect(fetchMock).toHaveBeenCalledWith(
      `${import.meta.env.VITE_BACKEND_URL}/api/register-invitation`,
      expect.objectContaining({
        method: 'POST',
        body: JSON.stringify({
          token: 'invite-token-123',
          name: 'New Member',
          email: 'newmember@example.com',
          password: 'password123',
          password_confirmation: 'password123',
          accepted_terms: true,
        }),
      }),
    );
  });
});
