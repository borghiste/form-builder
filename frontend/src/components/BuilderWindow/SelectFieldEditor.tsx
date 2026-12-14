import React, { useMemo, useState } from 'react';
import Add from '@mui/icons-material/Add';
import Close from '@mui/icons-material/Close';
import ContentPaste from '@mui/icons-material/ContentPaste';
import DeleteOutline from '@mui/icons-material/DeleteOutline';
import DragIndicator from '@mui/icons-material/DragIndicator';
import Visibility from '@mui/icons-material/Visibility';
import {
  Box,
  Button,
  Dialog,
  DialogContent,
  DialogTitle,
  FormControl,
  FormControlLabel,
  IconButton,
  InputLabel,
  MenuItem,
  Select,
  Switch,
  TextField,
  Typography,
} from '@mui/material';
import {
  type BuilderField,
  type SelectOption,
  useFormBuilderStore,
} from '../../stores/useFormBuilderStore';

type SelectFieldEditorProps = {
  fieldId: string | number | null;
  onClose: () => void;
};

function getOptions(options: BuilderField['options']): SelectOption[] {
  return (options ?? []).map((option) =>
    typeof option === 'string'
      ? { label: option, value: option }
      : option,
  );
}

export default function SelectFieldEditor({
  fieldId,
  onClose,
}: SelectFieldEditorProps) {
  const field = useFormBuilderStore((state) =>
    state.formFields.find((item) => item.id === fieldId),
  );
  const updateField = useFormBuilderStore((state) => state.updateField);
  const [pasteOpen, setPasteOpen] = useState(false);
  const [pastedOptions, setPastedOptions] = useState('');
  const [previewValue, setPreviewValue] = useState<string | string[]>('');
  const [draggedOptionIndex, setDraggedOptionIndex] = useState<number | null>(
    null,
  );
  const options = useMemo(() => getOptions(field?.options), [field?.options]);

  const update = (key: string, value: string | boolean | SelectOption[]) => {
    if (field) updateField(field.id, key, value);
  };

  const updateOption = (
    index: number,
    key: keyof SelectOption,
    value: string,
  ) => {
    update(
      'options',
      options.map((option, optionIndex) => {
        if (optionIndex !== index) return option;

        const updatedOption = { ...option, [key]: value };
        if (key === 'label' && !option.value.trim()) {
          updatedOption.value = value;
        }
        return updatedOption;
      }),
    );
  };

  const moveOption = (targetIndex: number) => {
    if (draggedOptionIndex === null || draggedOptionIndex === targetIndex) {
      return;
    }

    const reorderedOptions = [...options];
    const [draggedOption] = reorderedOptions.splice(draggedOptionIndex, 1);
    reorderedOptions.splice(targetIndex, 0, draggedOption);
    update('options', reorderedOptions);
    setDraggedOptionIndex(null);
  };

  const importPastedOptions = () => {
    const imported = pastedOptions
      .split(/\r?\n/)
      .map((option) => option.trim())
      .filter(Boolean)
      .map((option) => ({ label: option, value: option }));

    if (imported.length > 0) {
      update('options', [...options, ...imported]);
      setPastedOptions('');
      setPasteOpen(false);
    }
  };

  return (
    <Dialog
      open={Boolean(field)}
      onClose={onClose}
      fullWidth
      maxWidth='lg'
      aria-labelledby='select-field-editor-title'
      PaperProps={{
        sx: {
          width: 'min(1100px, calc(100% - 32px))',
          maxHeight: 'calc(100% - 48px)',
          bgcolor: 'background.paper',
          color: 'text.primary',
          borderRadius: 2,
        },
      }}
    >
      {field && (
        <>
          <DialogTitle
            id='select-field-editor-title'
            sx={{
              display: 'flex',
              justifyContent: 'space-between',
              alignItems: 'center',
              pb: 1,
              fontWeight:600
            }}
          >
            Select List Field Editor
            <IconButton aria-label='Close' onClick={onClose}>
              <Close />
            </IconButton>
          </DialogTitle>
          <DialogContent dividers sx={{ p: { xs: 1.5, sm: 2 } }}>
            <Box
              sx={{
                display: 'grid',
                gridTemplateColumns: { xs: '1fr', md: '1.2fr 1fr' },
                gap: 2,
              }}
            >
              <Box
                sx={{
                  border: 1,
                  borderColor: 'divider',
                  borderRadius: 2,
                  p: { xs: 1.5, sm: 2.5 },
                }}
              >
                <Typography variant='h6' mb={2}>
                  Select List Field
                </Typography>

                <TextField
                  fullWidth
                  label='label'
                  value={field.label}
                  onChange={(event) => update('label', event.target.value)}
                  sx={{ mb: 2 }}
                />

                <Typography variant='body2' color='text.secondary' mb={1}>
                  Type of select list
                </Typography>
                <Box sx={{ display: 'flex', gap: 1, mb: 2 }}>
                  <Button
                    fullWidth
                    variant={field.multiple ? 'outlined' : 'contained'}
                    onClick={() => update('multiple', false)}
                  >
                    Single
                  </Button>
                  <Button
                    fullWidth
                    variant={field.multiple ? 'contained' : 'outlined'}
                    onClick={() => update('multiple', true)}
                  >
                    Multiple
                  </Button>
                </Box>

                <Typography variant='body2' color='text.secondary' mb={1}>
                  Options
                </Typography>
                <Box sx={{ display: 'flex', flexDirection: 'column', gap: 1 }}>
                  {options.map((option, index) => (
                    <Box
                      key={index}
                      draggable
                      onDragStart={() => setDraggedOptionIndex(index)}
                      onDragOver={(event) => event.preventDefault()}
                      onDrop={() => moveOption(index)}
                      onDragEnd={() => setDraggedOptionIndex(null)}
                      sx={{
                        display: 'grid',
                        gridTemplateColumns: '24px minmax(0, 1.3fr) minmax(0, 1fr) 40px',
                        gap: 1,
                        alignItems: 'center',
                        p: 0.75,
                        border: 1,
                        borderColor: 'divider',
                        borderRadius: 1.5,
                      }}
                    >
                      <DragIndicator
                        fontSize='small'
                        sx={{ color: 'text.secondary', cursor: 'grab' }}
                      />
                      <TextField
                        size='small'
                        aria-label={`Label option ${index + 1}`}
                        placeholder='Label'
                        value={option.label}
                        onChange={(event) =>
                          updateOption(index, 'label', event.target.value)
                        }
                      />
                      <TextField
                        size='small'
                        aria-label={`Option value ${index + 1}`}
                        placeholder='Value'
                        value={option.value}
                        onChange={(event) =>
                          updateOption(index, 'value', event.target.value)
                        }
                      />
                      <IconButton
                        aria-label={`Remove option ${index + 1}`}
                        onClick={() =>
                          update(
                            'options',
                            options.filter(
                              (_, optionIndex) => optionIndex !== index,
                            ),
                          )
                        }
                      >
                        <DeleteOutline />
                      </IconButton>
                    </Box>
                  ))}
                </Box>

                <Box sx={{ display: 'flex', gap: 1, mt: 1 }}>
                  <Button
                    fullWidth
                    variant='outlined'
                    startIcon={<Add />}
                    onClick={() =>
                      update('options', [...options, { label: '', value: '' }])
                    }
                  >
                    Add Option
                  </Button>
                  <Button
                    variant='outlined'
                    startIcon={<ContentPaste />}
                    onClick={() => setPasteOpen((open) => !open)}
                  >
                    Paste List
                  </Button>
                </Box>

                {pasteOpen && (
                  <Box sx={{ mt: 1, display: 'flex', gap: 1 }}>
                    <TextField
                      fullWidth
                      multiline
                      minRows={2}
                      label='One option per line'
                      value={pastedOptions}
                      onChange={(event) => setPastedOptions(event.target.value)}
                    />
                    <Button onClick={importPastedOptions}>Import</Button>
                  </Box>
                )}

                <Box sx={{ mt: 2, borderTop: 1, borderColor: 'divider' }}>
                  <FormControlLabel
                    label='Required'
                    control={
                      <Switch
                        checked={Boolean(field.required)}
                        onChange={(event) =>
                          update('required', event.target.checked)
                        }
                      />
                    }
                  />

                </Box>
              </Box>

              <Box
                sx={{
                  bgcolor: 'background.default',
                  borderRadius: 2,
                  p: { xs: 1.5, sm: 2.5 },
                  minHeight: 260,
                }}
              >
                <Typography
                  variant='subtitle1'
                  color='text.secondary'
                  display='flex'
                  alignItems='center'
                  gap={1}
                  mb={1}
                >
                  <Visibility fontSize='small' />
                  Preview
                </Typography>
                <Box
                  sx={{
                    bgcolor: 'background.paper',
                    border: 1,
                    borderColor: 'divider',
                    borderRadius: 2,
                    p: 2,
                  }}
                >
                  <Typography fontWeight={600} mb={1}>
                    {field.label || 'Label del campo'}
                    {field.required && (
                      <Box component='span' color='error.main'>
                        {' '}
                        *
                      </Box>
                    )}
                  </Typography>
                  <FormControl fullWidth size='small'>
                    <InputLabel id='select-field-preview-label'>
                      Select an option
                    </InputLabel>
                    <Select
                      labelId='select-field-preview-label'
                      label="Select an option"
                      multiple={Boolean(field.multiple)}
                      value={
                        field.multiple
                          ? Array.isArray(previewValue)
                            ? previewValue
                            : []
                          : typeof previewValue === 'string'
                            ? previewValue
                            : ''
                      }
                      onChange={(event) =>
                        setPreviewValue(event.target.value)
                      }
                      renderValue={(selected) =>
                        Array.isArray(selected) && selected.length > 0
                          ? selected.join(', ')
                          : typeof selected === 'string' && selected
                            ? selected
                            : "Select an option"
                      }
                    >
                      {options
                        .filter((option) => option.label.trim() || option.value.trim())
                        .map((option, index) => {
                          const optionValue = option.value.trim() || option.label.trim();
                          return (
                            <MenuItem
                              key={`${optionValue}-${index}`}
                              value={optionValue}
                            >
                              {option.label.trim() || optionValue}
                            </MenuItem>
                          );
                        })}
                      {field.allowOther && (
                        <MenuItem value='__other__'>Altro</MenuItem>
                      )}
                    </Select>
                  </FormControl>
                </Box>
              </Box>
            </Box>
          </DialogContent>
          <Box sx={{ display: 'flex', justifyContent: 'flex-end', p: 2 }}>
            <Button variant='contained' onClick={onClose}>
              Add Field
            </Button>
          </Box>
        </>
      )}
    </Dialog>
  );
}
