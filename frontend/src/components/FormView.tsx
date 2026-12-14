import React, { useState } from 'react';
//COMPONENTS
import BasicButton from './UI/BasicButton';
//STORE

import {
  useAuthStore,
  useFormListStore,
  useFormBuilderStore,
  useEntriesStore,
} from '../stores/index';
import type { SelectOption } from '../stores/useFormBuilderStore';

//UTILS
import handleModalClose from '../utils/handleModalClose';


import {
  TextField,
  Box,
  Typography,
  FormControl,
  InputLabel,
  Select,
  MenuItem,
  Paper,
  Grid,
  FormControlLabel,
  Checkbox,
  ButtonGroup,
} from '@mui/material';

interface Field {
  id: string;
  name: string;
  type: string;
  label: string;
  required?: boolean;
  options?: Array<string | SelectOption>;
}

type FormFieldRecord = {
  id: string | number;
  name?: string;
  type: string;
  label: string;
  required?: boolean;
  options?: Array<string | SelectOption>;
  [key: string]: any;
};

type RenderProps = {
  name?: string;
  label?: string;
  value?: any;
  onChange?: (event: any) => void;
  disabled?: boolean;
  required?: boolean;
  options?: Array<string | SelectOption>;
  fullWidth?: boolean;
};

const renderSelect = (props: RenderProps) => (
  <FormControl fullWidth required={props.required}>
    <InputLabel id={`${props.name}-label`}>{props.label}</InputLabel>
    <Select
      labelId={`${props.name}-label`}
      id={props.name}
      name={props.name}
      value={props.value || ''}
      label={props.label}
      onChange={props.onChange}
      disabled={props.disabled}
      required={props.required}
    >
      {props.options?.map((option, index) => {
        const value = typeof option === 'string' ? option : option.value;
        const label = typeof option === 'string' ? option : option.label;

        return (
          <MenuItem key={`${value}-${index}`} value={value}>
            {label || value}
          </MenuItem>
        );
      })}
    </Select>
  </FormControl>
);

const renderedComponent: Record<
  string,
  (props: RenderProps) => React.ReactNode
> = {
  text: (props: RenderProps) => <TextField type='text' {...props} />,
  textarea: (props: RenderProps) => <TextField multiline rows={4} {...props} />,
  email: (props: RenderProps) => <TextField type='email' {...props} />,
  number: (props: RenderProps) => <TextField type='number' {...props} />,
  phone: (props: RenderProps) => <TextField type='tel' {...props} />,
  password: (props: RenderProps) => <TextField type='password' {...props} />,
  date: (props: RenderProps) => (
    <TextField type='date' InputLabelProps={{ shrink: true }} {...props} />
  ),
  time: (props: RenderProps) => (
    <TextField type='time' InputLabelProps={{ shrink: true }} {...props} />
  ),
  select: renderSelect,
  selectList: renderSelect,
  checkbox: (props: RenderProps) => (
    <FormControlLabel
      control={
        <Checkbox
          name={props.name}
          checked={props.value || false}
          onChange={props.onChange}
          disabled={props.disabled}
          required={props.required}
        />
      }
      label={props.label}
      required={props.required}
    />
  ),
};

export default function FormView({
  disabledFields,
  entries,
}: {
  disabledFields?: boolean;
  entries?: any;
}) {
  const { selectedForm } = useFormListStore();
  const formFields = useFormBuilderStore((state) => state.formFields);
  const {
    submitForm,
    isSubmitting,
    submissionError: submitError,
    submitted,
    clearSubmissionState,
  } = useEntriesStore();

  
  const userName =
    useAuthStore((state) => state.user as { name?: string } | null)?.name ?? '';
  const [entryData, setEntryData] = useState({ form_fields: entries || {} });
  

  const handleChange = (e: any) => {
    const { name, value, type, checked } = e.target;
    setEntryData((prev) => ({
      ...prev,
      form_fields: {
        ...prev.form_fields,
        [name]: type === 'checkbox' ? checked : value,
      },
    }));
  };


  const handleReset = () => {
    setEntryData({ form_fields: entries || {} });
    clearSubmissionState();
  };

  const handleSubmit = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    clearSubmissionState();

    if (!selectedForm) {
      return;
    }

    await submitForm(selectedForm.id, entryData);
  };

  return (
    <Paper
      sx={{
        p: 4,
        borderRadius: 3,
        display: 'flex',
        flexDirection: 'column',
        backgroundColor: 'background.default',
        width: { xs: '50vw', sm: '100%', md: '50vw' },
        overflowY: 'auto',
      }}
      elevation={3}>
      <Box>
        <Box
          sx={{
            display: 'flex',
            justifyContent: 'space-between',
            alignItems: 'center',
            mb: 2,
          }}
        >
          
          <Typography variant='h5' component='h1' gutterBottom>
          { selectedForm?.name && selectedForm.name }
          </Typography>
          {!disabledFields && (
            <BasicButton
              color='magenta.dark'
              text='x'
              size='small'
              onClick={handleModalClose}
            />
          )}
        </Box>
        <Typography sx={{ mb: 2 }} variant='body1' color='text.secondary'>
          {selectedForm?.description ? selectedForm.description  : 'No description provided.'}
        </Typography>
        <Box component='form' onSubmit={handleSubmit}>
          {submitError && (
            <Typography role='alert' color='error' sx={{ mb: 2 }}>
              {submitError}
            </Typography>
          )}
          {submitted && (
            <Typography role='status' color='success.main' sx={{ mb: 2 }}>
              Form submitted successfully.
            </Typography>
          )}
          <Grid
            container
            spacing={2}
            sx={{ display: 'flex', flexDirection: 'column' }}
          >
          
            {formFields?.map((field: any) => {
              const Component =
                renderedComponent[field.type] ?? renderedComponent.text;
              const fieldKey = field.label || String(field.id);
              return (
                <Grid key={String(field.id)}>
                  
                  <Component
                    label={field.label}
                    name={fieldKey}
                    value={entryData.form_fields[fieldKey] ?? ''}
                    onChange={handleChange}
                    disabled={disabledFields}
                    required={!!field.required}
                    options={field.options}
                    fullWidth
                  />
                </Grid>
              );
            })}
            {/* submit button */}
            <ButtonGroup
              sx={{
                mt: 2,
                mb: 2,
                display: 'flex',
                justifyContent: 'center',
              }}
            >
              <BasicButton
                text={'submit'}
                type={'submit'}
                color={'cyan.main'}
                textColor={'white'}
                disabled={isSubmitting}
              />

              {/* reset button */}

              <BasicButton
                text={'reset'}
                variant={'outlined'}
                onClick={handleReset}
                type={'button'}
              />
            </ButtonGroup>
          </Grid>
        </Box>
      </Box>
    </Paper>
  );
}
