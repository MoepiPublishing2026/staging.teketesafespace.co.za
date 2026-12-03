<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sign Out | Tekete SafeSpace</title>

    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background: #ffffff;
            min-height: 100vh;
            color: #545454;
        }

        .page-wrapper {
            max-width: 1000px; /* Adjust this to make the whole page wider or narrower */
            margin: 0 auto;    /* Centers the whole page */
            padding: 40px 20px; /* Gives breathing room on the edges */
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 22px;
        }

                .page-header h1 {
            font-family: 'Montserrat', sans-serif;
            font-weight: 700; /* Bold */
            font-size: 22px;
            color: #555F70;
            width: 241.8px;    /* Matches your spec */
            height: 35.1px;    /* Matches your spec */
            line-height: 35.1px;
            margin: 0;
        }

        .admin-name {
            font-size: 25px;
            font-weight: 400;
        }

                .logout-container {
            /* 1. Change margin to 'auto' for left/right to center the box */
            margin: 130px auto 40px; 
            
            /* 2. Set a maximum width so it stops stretching on big screens */
            max-width: 850px; 
            
            /* 3. Ensure it still fits nicely on smaller screens (preserves the 22px gap) */
            width: calc(100% - 44px); 
            
            /* 4. Reduce min-height if 625px feels too tall for you */
            min-height: 550px; 
            
            /* Keep your existing border and flex settings */
            border: 4px solid #c7da30; /* Or 5px depending on your last step */
            border-radius: 10px !important;

            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;

            padding: 40px 20px;
            text-align: center;
        }

        .logout-icon {
            width: 140px;
            height: 140px;
            background: #d1efff;
            border-radius: 50%;

            display: flex;
            justify-content: center;
            align-items: center;

            margin-bottom: 50px;
        }

        .logout-icon-img {
    width: 85px;
    height: 85px;
    object-fit: contain;
              }

                .logout-container h2 {
            font-family: 'Montserrat', sans-serif;
            font-weight: 700; /* Bold */
            font-size: 22px;
            color: #555F70;
            width: 397.8px;      /* Matches your spec */
            height: 35.1px;      /* Matches your spec */
            line-height: 35.1px; /* Centers text vertically */
            margin-bottom: 48px; /* Keeps the spacing below it */
        }

                .logout-container p {
            font-family: 'Montserrat', sans-serif;
            font-weight: 400; /* Regular */
            font-size: 15px;
            color: #555F70;
            width: 507.1px;      /* Matches your spec */
            height: 52px;        /* Matches your spec */
            line-height: 26px;   /* 2 lines of text at 26px height = 52px total */
            margin-bottom: 55px; /* Keeps the spacing below it */
        }

        .logout-buttons {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 115px;
        }

                .logout-buttons a,
        .logout-buttons button {
            width: 220.5px;      /* Matches your spec exactly */
            height: 57.4px;      /* Matches your spec exactly */
            border: none;
            border-radius: 17px; /* Smooth rounded corners */

            background: #38b6ff; /* Shape color */
            color: #FEFEFE;      /* Text color */

            font-family: 'Montserrat', sans-serif;
            font-weight: 400;    /* Regular */
            font-size: 15px;     /* Matches your spec */

            cursor: pointer;
            text-decoration: none;

            display: flex;
            align-items: center;
            justify-content: center;

            transition: background 0.2s ease;
        }

        .logout-buttons a:hover,
        .logout-buttons button:hover {
            background: #219fe8;
        }

        @media (max-width: 700px) {

            .page-header h1 {
                font-size: 25px;
            }

            .admin-name {
                font-size: 14px;
            }

            .logout-container {
    margin: 30px 22px 30px;
    min-height: 625px;

    border: 5px solid #c7da30;
    border-radius: 13px;

    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;

    padding: 30px 20px;
    text-align: center;
}

            .logout-icon {
                width: 100px;
                height: 100px;
                margin-bottom: 30px;
            }

            .logout-container h2 {
                font-size: 23px;
                margin-bottom: 25px;
            }

            .logout-container p {
                font-size: 16px;
                margin-bottom: 35px;
            }

            .logout-buttons {
                flex-direction: column;
                gap: 18px;
                width: 100%;
            }

            .logout-buttons a,
            .logout-buttons button {
                width: 85%;
                height: 55px;
                font-size: 18px;
            }
        }
    </style>
</head>

<body>

    <header class="page-header">
        <h1>Sign Out</h1>

        <span class="admin-name">
            {{ auth()->user()->name ?? 'Administrator' }}
        </span>
    </header>

    <main class="logout-container">

        <div class="logout-icon">
    <img src="{{ asset('images/7.png') }}"
         alt="Sign out"
         class="logout-icon-img">
</div>

        <h2>Sign out of your account?</h2>

        <p>
            Are you sure you want to sign out? You will need
            to log in again to access the system.
        </p>

        <div class="logout-buttons">

            {{-- Cancel --}}
            <a href="{{ url('/provincial-admin/dashboard') }}">
                Cancel
            </a>

            {{-- Confirm Sign Out --}}
            <form action="{{ route('logout') }}" method="POST">
                @csrf

                <button type="submit">
                    Sign Out
                </button>
            </form>

        </div>

    </main>

</body>
</html>