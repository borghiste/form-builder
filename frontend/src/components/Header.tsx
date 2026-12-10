import React, { useState } from 'react';
// MUI
import {
  Box,
  Switch,
  Button,
  Typography,
  AppBar,
  Link
} from '@mui/material';
import DarkModeIcon from '@mui/icons-material/DarkMode';
import LightModeIcon from '@mui/icons-material/LightMode';
import MenuIcon from '@mui/icons-material/Menu';
import Toolbar from '@mui/material/Toolbar';
import IconButton from '@mui/material/IconButton';
import Menu from '@mui/material/Menu';
import Container from '@mui/material/Container';
import MenuItem from '@mui/material/MenuItem';

// COMPONENTS



// REDUX

import { useNavigate } from 'react-router-dom';
import { useThemeStore, useAuthStore } from '../stores/index';

export default function Header() {
  const navigate = useNavigate();
  const { user, subdomain, logoutUser } = useAuthStore();
  const { darkMode, toggleDarkMode } = useThemeStore();

  const [anchorElNav, setAnchorElNav] = useState<null | HTMLElement>(null);
 

  const handleOpenNavMenu = (event: React.MouseEvent<HTMLElement>) => {
    setAnchorElNav(event.currentTarget);
  };

  const handleCloseNavMenu = () => {
    setAnchorElNav(null);
  };

  const handleLogout = () => {
    logoutUser();
    navigate('/login');
  };

  const handleThemeToggle = () => {
    toggleDarkMode();
    
  };

  // Costruzione dinamica delle pagine in base allo stato utente
  const pages = [
    
     !user?.id && { name: 'Home', path: '/' },

    
    ...(user?.id
      ? [
          {
            name: 'forms',
            path:
              subdomain != undefined && user ? `/${subdomain}/forms` : '/login',
          },
          {
            name: 'entries',
            path: `/${subdomain}/entries`,
          },
       
        
          {
            name: 'logout',
            path: '/login',
            onClick: handleLogout,
          },
        ]
      : [{ name: 'Login', path: '/login' }]),
  ];

  return (
    <AppBar
      component='header'
      position='sticky'
      sx={{ bgcolor: 'background.default' }}
    >
      <Container maxWidth='xl'>
        <Toolbar disableGutters>
          {/* Logo / Brand - Desktop */}
          
          <Typography
            variant='h5'
            component='a'
            href='/'
            sx={{
              mr: 2,
              display: { xs: 'none', md: 'flex' },
              flexGrow: 1,
              fontFamily: 'monospace',
              fontWeight: 650,
              letterSpacing: '.2rem',
              color: 'text.primary',
              textDecoration: 'none',
            }}
          >
            PickForm
          </Typography>

          {/* Menu Mobile */}
          <Box
            sx={{
              flexGrow: { xs: 0, md: 1 },
              display: { xs: 'flex', md: 'none' },
              order: { xs: 3, md: 1 },
            }}
          >
            <IconButton
              size='large'
              aria-label='menu di navigazione'
              aria-controls='menu-appbar'
              aria-haspopup='true'
              onClick={handleOpenNavMenu}
              color='inherit'
            >
              <MenuIcon />
            </IconButton>

            <Menu
              id='menu-appbar'
              anchorEl={anchorElNav}
              anchorOrigin={{
                vertical: 'bottom',
                horizontal: 'right',
              }}
              keepMounted
              transformOrigin={{
                vertical: 'top',
                horizontal: 'right',
              }}
              open={Boolean(anchorElNav)}
              onClose={handleCloseNavMenu}
              sx={{ display: { xs: 'block', md: 'none' } }}
            >
              {pages.map((page) => (
                <MenuItem
                  key={page.name}
                  onClick={() => {
                    handleCloseNavMenu();
                    if (page.onClick) {
                      page.onClick();
                    }
                  }}
                >
                  <Typography
                    component='a'
                    to={page.path}
                    sx={{
                      textAlign: 'center',
                      textDecoration: 'none',
                      color: 'text.primary',
                      width: '100%',
                    }}
                  >
                    {page.name}
                  </Typography>
                </MenuItem>
              ))}
            </Menu>
          </Box>
          <Box
            sx={{
              display: 'flex',
              flexDirection: 'column',
              alignItems: 'center',
              flexGrow: { xs: 1, md: 0 },
              marginRight: 0,
              order: { xs: 2, md: 0 },
            }}
          >
            {/* Logo / Brand - Mobile */}
            <Typography
              variant='h6'
              component='a'
              href='/'
              sx={{
                flexGrow: 1,
                display: { xs: 'flex', md: 'none' },
                fontFamily: 'monospace',
                fontWeight: 650,
                letterSpacing: '.2rem',
                color: 'text.primary',
                textDecoration: 'none',
                justifyContent: 'center',
              }}
            >
              PickForm
            </Typography>
          </Box>

          {/* Menu Desktop */}
          <Box
            component='nav'
            sx={{ flexGrow: 1, display: { xs: 'none', md: 'flex' } }}
          >
            {pages.map((page) => (
              <Button
                key={page.name}
                onClick={(e) => {
                  if (page.onClick) {
                    e.preventDefault();
                    page.onClick();
                  }
                }}
                sx={{ my: 2, display: 'block' }}
              >
                <Link
                  href={page.path}
                  sx={{
                    color: 'text.primary',
                    textDecoration: 'none',
                  }}
                >
                  {page.name}
                </Link>
              </Button>
            ))}
          </Box>

          {/* Theme Toggle e User Info */}
          <Box
            sx={{
              flexGrow: 0,
              display: 'flex',
              alignItems: 'center',
              gap: 1,
              order: { xs: 1, md: 3 },
            }}
          >
            <LightModeIcon
              sx={{
                color: darkMode ? 'primary.main' : 'warning.main',
              }}
            />
            <Switch
              color='primary'
              checked={darkMode}
              onChange={handleThemeToggle}
              inputProps={{ 'aria-label': 'change light/dark theme' }}
            />
            <DarkModeIcon
              sx={{
                color: darkMode ? 'primary.main' : 'text.primary',
              }}
            />

            {user?.id && (
              <Typography
                variant='body2'
                component='span'
                sx={{
                  ml: 2,
                  color: 'text.primary',
                }}
              >
                Welcome, {user.name}
              </Typography>
            )}
          </Box>
        </Toolbar>
      </Container>
    </AppBar>
  );
}
