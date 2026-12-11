import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { render, screen, waitFor } from '@testing-library/react';
import '@testing-library/jest-dom';
import userEvent from '@testing-library/user-event';
import { BrowserRouter } from 'react-router-dom';
import RegistrationForm from '../../routes/RegistrationForm';
import { act } from 'react';

// // ---------------------------------------------------------------------------
// // State and mocks —
// // ---------------------------------------------------------------------------
const mockSetField = vi.fn();
const mockRegister = vi.fn();
const mockUseNavigate = vi.fn();
const mockMessage = vi.fn();

// // ---------------------------------------------------------------------------
// // Mock react-router-dom
// // ---------------------------------------------------------------------------
vi.mock('react-router-dom', async () => {
  const actual = await vi.importActual('react-router-dom');
  return { ...actual, useNavigate: () => mockUseNavigate };
});

// // ---------------------------------------------------------------------------
// // Mock useRegistrationStore
// // ---------------------------------------------------------------------------
vi.mock('../../stores/useRegistrationStore', async () => {
  const { useState } =
    await vi.importActual<typeof import('react')>('react');

  return {
    useRegistration: () => {
      const [state, setState] = useState({
        owner_name: '',
        email: '',
        organization_name: '',
        password: '',
        password_confirmation: '',
        accepted_terms: false,
      });

      const setField = (field: string, value: string | boolean) => {
        mockSetField(field, value);
        setState((current) => ({ ...current, [field]: value }));
      };

      return {
        ...state,
        loading: false,
        error: null,
        errors: null,
        success: false,
        setField,
        register: mockRegister,
      };
    },
  };
});

// // ---------------------------------------------------------------------------
// // Mock useModalStore — non usato nei test ma importato dal componente
// // ---------------------------------------------------------------------------
vi.mock('../../stores/useModalStore', () => ({
  useModalStore: () => ({
    open: false,
    message: '',
    openModal: vi.fn(),
    closeModal: vi.fn(),
  }),
}));

// // ---------------------------------------------------------------------------
// // Mock componenti UI
// // ---------------------------------------------------------------------------
vi.mock('../../components/UI/BasicButton', () => ({
  default: ({ text, type }: { text: string; type?: string }) => (
    <button type={type ?? 'button'}>{text}</button>
  ),
}));

vi.mock('../../components/ModalWindow', () => ({
  default: ({ message }: { message: string }) => <div>{message}</div>,
}));

// // ---------------------------------------------------------------------------
// // Helper — render
// // ---------------------------------------------------------------------------
const renderForm = () =>
  render(
    <BrowserRouter>
      <RegistrationForm />
    </BrowserRouter>,
  );

// // ---------------------------------------------------------------------------
// // Helper — compila tutti i campi del form
// // Accetta overrides per personalizzare i valori per test specifici
// // ---------------------------------------------------------------------------
const fillForm = async (
  user: ReturnType<typeof userEvent.setup>,
  overrides: Record<string, string> = {},
) => {
  const defaults = {
    owner_name: 'Mario Rossi',
    email: 'mario@example.com',
    company: 'Acme Srl',
    password: 'Password1!',
    confirmPassword: 'Password1!',
  };
  const data = { ...defaults, ...overrides };

  await user.type(screen.getByLabelText(/full name/i), data.owner_name);
  await user.type(screen.getByLabelText(/^email/i), data.email);
  await user.type(screen.getByLabelText(/company name/i), data.company);
  await user.type(screen.getByLabelText(/^password/i), data.password);
  await user.type(
    screen.getByLabelText(/confirm password/i),
    data.confirmPassword,
  );
  await user.click(screen.getByLabelText(/accept terms/i));
};

// // ---------------------------------------------------------------------------
// // Suite
// // --------------------------------------------------------------------------

describe('RegistrationForm component', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  afterEach(() => {
    vi.useRealTimers();
  });

  it('should render all form fields', () => {
    renderForm();

    expect(screen.getByLabelText(/full name/i)).toBeInTheDocument();
    expect(screen.getByLabelText(/^email/i)).toBeInTheDocument();
    expect(screen.getByLabelText(/company name/i)).toBeInTheDocument();
    expect(screen.getByLabelText(/^password/i)).toBeInTheDocument();
    expect(screen.getByLabelText(/confirm password/i)).toBeInTheDocument();
    expect(screen.getByLabelText(/accept terms/i)).toBeInTheDocument();
    expect(
      screen.getByRole('button', { name: /register/i }),
    ).toBeInTheDocument();
  });

  it('should call register, show success message and redirect to /login after 3s', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true });
    const user = userEvent.setup({ advanceTimers: vi.advanceTimersByTime });
    mockRegister.mockResolvedValue({
      message:
        'Registration successful. Please check your email for verification.',
    });

    renderForm();
    await fillForm(user);
    await user.click(screen.getByRole('button', { name: /register/i }));

    // register
    await waitFor(() => {
      expect(mockRegister).toHaveBeenCalled();
    });

    expect(
      await screen.findByText(
        /Registration successful\. Please check your email for verification\./i,
      ),
    ).toBeInTheDocument();

    // redirect after 3 seconds
    await act(async () => vi.advanceTimersByTime(3000));

    await waitFor(() => {
      expect(mockUseNavigate).toHaveBeenCalledWith('/login');
    });

    vi.useRealTimers();
  });
});
