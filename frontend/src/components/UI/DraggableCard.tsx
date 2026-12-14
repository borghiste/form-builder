import React from 'react';
/// MUI
import {
  Card,
  CardContent,
  IconButton,
  Typography,
  TextField,
  Box,
  FormControl,
  Checkbox,
  FormControlLabel,
  InputLabel,
  Select,
  MenuItem,
  TextareaAutosize,
} from '@mui/material';
import DeleteIcon from '@mui/icons-material/Delete';
import { useFormBuilderStore } from '../../stores';

type Field = {
  id: string | number;
  label: string;
  type: string;
  required?: boolean;
  options?: Array<string | { label: string; value: string }>;
  multiple?: boolean;
  [key: string]: unknown;
};

type DraggableCardProps = {
  field: Field;
  selectedField: { id: string | number } | null;
  handleFieldClick: (field: Field) => void;
  handleDeleteField: (id: string | number) => void;
  onDragStart?: React.DragEventHandler<HTMLDivElement>;
  onDragOver?: React.DragEventHandler<HTMLDivElement>;
  handleDrop?: (e: React.DragEvent<HTMLDivElement>, index: number) => void;
  index?: number;
};

export default function DraggableCard({
  field,
 
  selectedField,
  handleFieldClick,
  
  onDragStart,

}: DraggableCardProps) {
 const selectedFieldId = useFormBuilderStore((s) => s.selectedFieldId)
 const deleteField = useFormBuilderStore((s) => s.deleteField);

const  handleDeleteField = () => {
  deleteField(selectedFieldId)

 
}

  return (
    <Card
      draggable
      onDragStart={onDragStart}
      onClick={() => handleFieldClick(field)}
      elevation={selectedField?.id === field.id ? 4 : 1}
      sx={{
        width: '100%',
        cursor: 'grab',
        backgroundColor: 'background.default',
        p: 2,
        '&:hover': { boxShadow: 3 },
      }}
    >
      <CardContent sx={{ display: 'flex', flexDirection: 'column', gap: 1 }}>
        <FormControl>
          <>
            <Typography
              component='label'
              sx={{
                display: 'block',
                fontSize: 14,
                fontWeight: 500,
                mb: 1,
                zIndex: 9,
              }}
            >
              {field.label}{' '}
              {!!field.required && (
                <Box component='span' sx={{ color: 'red' }}>
                  *
                </Box>
              )}
            </Typography>

            {['text', 'email', 'number', 'phone', 'password'].includes(
              field.type,
            ) && <TextField type={field.type} disabled label={field.label} />}

            {field.type == 'textarea' && <TextareaAutosize />}

            {['time', 'date'].includes(field.type) && (
              <TextField type={field.type} disabled />
            )}

            {field.type == 'select' && (
              <FormControl fullWidth>
                <InputLabel id={`select-label-${field.id}`}>
                  {field.label}
                </InputLabel>
                <Select
                  disabled
                  labelId={`select-label-${field.id}`}
                  id={`select-${field.id}`}
                  label={field.label}
                  multiple={Boolean(field.multiple)}
                  value={field.multiple ? [] : ''}
                >
                  {field.options?.map((option, index) => {
                    const label =
                      typeof option === 'string' ? option : option.label;
                    const value =
                      typeof option === 'string' ? option : option.value;
                    return (
                      <MenuItem key={`${value}-${index}`} value={value}>
                        {label || value}
                      </MenuItem>
                    );
                  })}
                </Select>
              </FormControl>
            )}

            {field.type == 'checkbox' && (
              <FormControlLabel
                control={<Checkbox disabled />}
                label={field.label}
              />
            )}
          </>
        </FormControl>
        <IconButton
          onClick={(e) => {
            e.stopPropagation();
            handleDeleteField(field.id);
          }}
        >
          <DeleteIcon
            fontSize='medium'
            sx={{ '&:hover': { color: 'magenta.dark' } }}
          />
        </IconButton>
      </CardContent>
    </Card>
  );
}
