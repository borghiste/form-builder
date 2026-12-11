import React, { useEffect, useLayoutEffect, useRef, useState } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';

// COMPONENTS
import BasicButton from '../components/UI/BasicButton';

// MUI
import {
  Box,
  Checkbox,
  FormControlLabel,
  Stack,
  TextField,
  Typography,
} from '@mui/material';
// STORE
import { useRegistration } from '../stores/useRegistrationStore';

export default function RegistrationForm() {
  const [searchParams] = useSearchParams();
  const [invitationToken] = useState(() =>
    new URLSearchParams(window.location.hash.slice(1)).get('token'),
  );
  const invitationEmail = searchParams.get('email');
  const invitationOrganizationName = searchParams.get('organization_name');

  const {
    owner_name,
    email,
    organization_name,
    password,
    loading,
    error,
    errors,
    success,
    setField,
    register,
    token,
  } = useRegistration();
  const navigate = useNavigate();

  useLayoutEffect(() => {
    const hashParams = new URLSearchParams(window.location.hash.slice(1));
    if (hashParams.has('token')) {
      window.history.replaceState(
        window.history.state,
        '',
        `${window.location.pathname}${window.location.search}`,
      );
    }
  }, []);

  useEffect(() => {
    if (invitationToken) {
      setField('token', invitationToken);
    }

    if (invitationEmail) {
      setField('email', invitationEmail);
    }

    if (invitationOrganizationName) {
      setField('organization_name', invitationOrganizationName);
    }
  }, [
    invitationToken,
    invitationEmail,
    invitationOrganizationName,
    setField,
  ]);

  const [message, setMessage] = useState('');
  const attempt = useRef(0);

  async function handleRegistration(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setMessage('');

    if (attempt.current >= 5) {
      setMessage('Too many registration attempts. Please try again later.');
      return;
    }

    const response = await register(invitationToken ?? token);

    if (response) {
      setMessage(response.message ?? 'Registration successful.');

      setTimeout(() => {
        navigate('/login');
      }, 3000);
    }

    attempt.current++;
  }

  return (
    <>
      <Box
        component='form'
        onSubmit={handleRegistration}
        mx='auto'
        mt={8}
        p={4}
        boxShadow={3}
        borderRadius={2}
        sx={{ height: '100vh' }}
      >
        <Stack spacing={3}>
          <Typography
            variant='h5'
            color='text.secondary'
            fontWeight='bold'
            textAlign='center'
          >
            Create your account
          </Typography>

          <TextField
            name='fullName'
            label='Full Name'

            onChange={(e) => setField('owner_name', e.target.value)}
            error={!!errors?.owner_name}
            helperText={errors?.owner_name?.[0]}
            fullWidth
             required
          />

          <TextField
            name='email'
            label='Email'
            type='email'
            value={invitationEmail ?? email}

            onChange={(e) => setField('email', e.target.value)}
            error={!!errors?.email}
            helperText={errors?.email?.[0]}
            required
            fullWidth
          />

          <TextField
            name='company'
            label='Company Name'
            value={organization_name}
            onChange={(e) => setField('organization_name', e.target.value)}
            sx={{ display: invitationToken ? 'none' : undefined }}
            fullWidth
            required
          />

          <TextField
            name='password'
            label='password'
            type='password'
            id='password'
            onChange={(e) => setField('password', e.target.value)}
            error={!!errors?.password}
            helperText={errors?.password?.[0]}
            fullWidth
            required
          />

          <TextField
            name='confirmPassword'
            label='confirm password'
            type='password'

            onChange={(e) => setField('password_confirmation', e.target.value)}
            error={!!errors?.password_confirmation}
            helperText={errors?.password_confirmation?.[0]}
            fullWidth
            required
          />

          <FormControlLabel
            control={
              <Checkbox
                name='acceptedTerms'
                required

                onChange={(e) => setField('accepted_terms', e.target.checked)}
              />
            }
            label={
              <Box
                component={Link}
                to='/terms-and-privacy'
                target='_blank'
                sx={{
                  color: 'text.primary',
                  textDecoration: 'none',
                  '&:hover': {
                    color: 'cyan.main',
                    textDecoration: 'underline',
                  },
                }}
              >
                Accept terms and privacy policy
              </Box>
            }
          />

          {errors?.accepted_terms && (
            <Typography color='error' variant='body2'>
              {errors.accepted_terms[0]}
            </Typography>
          )}

          <BasicButton
            text={loading ? 'Loading...' : 'Register'}
            color='cyan.main'
            textColor='white'
            type='submit'
          />
          {error && (
            <Typography
              color='error'
              role='alert'
              variant='body2'
              textAlign='center'
            >
              {error}
            </Typography>
          )}
          {message && (
            <Typography
              color='success.main'
              variant='body2'
              textAlign='center'
              role='status'
            >
              {message}
            </Typography>
          )}
          <Typography
            variant='body2'
            textAlign='center'
            color={error ? 'red' : 'text.secondary'}
          >
            {'Already have an account? '}
            <Link
              to='/login'
              style={{ color: 'cyan.main', textDecoration: 'none' }}
            >
              Login
            </Link>
          </Typography>
        </Stack>
      </Box>
    </>
  );
}
