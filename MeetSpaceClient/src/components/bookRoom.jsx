import React, { useState } from "react";
import { useDispatch } from "react-redux";
import { useBookingRequestMutation } from "../services/bookMeetSpaceAPI";
import { setBookingAcknowledgement } from "../slices/bookMeetSpaceSlice";
import { useNavigate } from "react-router-dom";

function BookMeetingRoom({ roomId }) {
  const dispatch = useDispatch();
  const [error, setError] = useState(null);
  const [bookingDetails, setBookingDetails] = useState({
    roomId: roomId,
    date: "",
    startTime: "",
    endTime: "",
    duration: "",
  });
  const navigate = useNavigate();

  const handleInputChange = (e) => {
    setBookingDetails({ ...bookingDetails, [e.target.name]: e.target.value });
  };

  const [bookingRequest, { isLoading }] = useBookingRequestMutation();

  const handleBookingSubmit = async (e) => {
    e.preventDefault();
    setError(null);
    try {
      // unwrap() throws when the API refuses the booking (slot taken,
      // invalid input), so we only leave the page on success.
      const response = await bookingRequest(bookingDetails).unwrap();
      dispatch(setBookingAcknowledgement(response));
      navigate("/dashboard");
    } catch (err) {
      setError(err.data?.message ?? "Could not book the room. Please try again.");
    }
  };
  return (
    <>
      <form onSubmit={handleBookingSubmit}>
        <label>
          Date:
          <input
            type="date"
            name="date"
            value={bookingDetails.date}
            onChange={handleInputChange}
          />
        </label>
        <br />
        <label>
          Meeting starts at:
          <input
            type="time"
            name="startTime"
            value={bookingDetails.startTime}
            onChange={handleInputChange}
          />
        </label>
        <br />
        <label>
          Meeting ends at:
          <input
            type="time"
            name="endTime"
            value={bookingDetails.endTime}
            onChange={handleInputChange}
          />
        </label>
        <br />
        <label>
          Duration (in hours):
          <input
            type="number"
            name="duration"
            value={bookingDetails.duration}
            onChange={handleInputChange}
          />
        </label>
        <br />
        {error && <p className="error">{error}</p>}
        <button type="submit" disabled={isLoading}>
          Confirm Booking
        </button>
      </form>
    </>
  );
}

export default BookMeetingRoom;
