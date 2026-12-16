import React from 'react';
//MUI
import { Typography, Paper } from '@mui/material';
import {
  useFormBuilderStore,
  type FieldTemplate,
} from '../../stores';

export default function FieldButton({
  field,
  Icon,
  name,
}: Readonly<{
  field: FieldTemplate;
  Icon: React.ElementType;
  name: string;
}>) {
  const startTemplateDrag = useFormBuilderStore(
    (state) => state.startTemplateDrag,
  );
  const clearDragState = useFormBuilderStore(
    (state) => state.clearDragState,
  );

  const handleDragStart = (event: React.DragEvent) => {
    startTemplateDrag(field);
    event.dataTransfer.effectAllowed = 'copy';
    event.dataTransfer.setData('text/plain', 'new-field');
    event.dataTransfer.setData('application/json', JSON.stringify(field));
  };

  return (
    <Paper
      draggable
      onDragStart={handleDragStart}
      onDragEnd={clearDragState}
      onMouseDown={(e) => (e.currentTarget.style.cursor = 'grabbing')}
      onMouseUp={(e) => (e.currentTarget.style.cursor = 'grab')}
      sx={{
        p: '0.75rem 1rem',
        bgcolor: 'background.default',
        borderRadius: '0.375rem',
        cursor: 'grab',
        display: 'flex',
        alignItems: 'center',
        gap: '0.75rem',

        transition: 'background-color 0.2s ease',
        '&:hover': {
          bgcolor: 'gray.light',
        },
      }}
    >
      {Icon && <Icon />}
      <Typography>{name}</Typography>
    </Paper>
  );
}
